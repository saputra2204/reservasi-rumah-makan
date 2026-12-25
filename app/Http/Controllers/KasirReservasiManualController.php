<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\PembuatReservasi;
use App\Services\PengecekKetersediaanMeja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

/**
 * Kasir: input reservasi manual dan pesanan Walk-In.
 */
class KasirReservasiManualController extends Controller
{
    public function create(
        Request $request,
        PengecekKetersediaanMeja $tableAvailabilityChecker
    ): View {
        $this->cashier();

        /*
         * Form ini digunakan untuk dua jenis transaksi:
         *
         * reservation = reservasi manual oleh Kasir
         * walk_in     = pelanggan datang langsung
         */
        $mode = $request->query('mode') === 'walk_in'
            ? 'walk_in'
            : 'reservation';

        $isWalkIn = $mode === 'walk_in';

        /*
         * Walk-In selalu menggunakan tanggal dan waktu saat ini.
         * Reservasi manual tetap dapat memilih tanggal dan jam.
         */
        if ($isWalkIn) {
            $now = now('Asia/Jakarta');

            $selectedDate = $now->toDateString();
            $selectedTime = $now->format('H:i');
        } else {
            $selectedDate = $request->query(
                'reservation_date',
                now('Asia/Jakarta')->toDateString()
            );

            $selectedTime = $request->query('reservation_time');
        }

        $isSlotSelected =
            filled($selectedDate)
            && filled($selectedTime);

        /*
        * Walk-In tidak dibatasi jam operasional.
        * Reservasi manual mengikuti jam operasional dan hari tutup dari pengaturan admin.
        */
        $isWithinBusinessHours =
            $isWalkIn
            || ! $isSlotSelected
            || \App\Models\RestaurantSetting::isOpenAt(
                (string) $selectedDate,
                (string) $selectedTime
            );

        $favoriteMenus = Menu::query()
            ->available()
            ->featured()
            ->orderBy('name')
            ->get();

        $otherMenus = Menu::query()
            ->available()
            ->where('is_featured', false)
            ->orderBy('name')
            ->get();

        $tables = (
            $isSlotSelected
            && $isWithinBusinessHours
        )
            ? $tableAvailabilityChecker->availableTablesForSlot(
                $selectedDate,
                $selectedTime
            )
            : collect();

        /*
         * Walk-In menampilkan semua meja aktif beserta statusnya
         * (tersedia / digunakan). Meja yang digunakan tidak bisa dipilih.
         * Reservasi manual tetap hanya menampilkan meja yang tersedia.
         */
        $availableTableIds = $tables->pluck('id')->all();

        $allTables = (
            $isWalkIn
            && $isSlotSelected
            && $isWithinBusinessHours
        )
            ? RestaurantTable::query()
            ->available()
            ->active()
            ->orderBy('table_number')
            ->get()
            : $tables;

        $reservationDurationMinutes =
            PengecekKetersediaanMeja::RESERVATION_DURATION_MINUTES;

        /*
         * Status meja saat ini (dipakai / akan dipakai) untuk tampilan Walk-In.
         */
        $occupancy = $isWalkIn
            ? $tableAvailabilityChecker->currentOccupancy($allTables)
            : collect();

        return view(
            'kasir.reservasi-manual.tambah',
            compact(
                'mode',
                'isWalkIn',
                'favoriteMenus',
                'otherMenus',
                'tables',
                'allTables',
                'availableTableIds',
                'selectedDate',
                'selectedTime',
                'isSlotSelected',
                'isWithinBusinessHours',
                'reservationDurationMinutes',
                'occupancy'
            )
        );
    }

    public function store(
        Request $request,
        PembuatReservasi $reservationCreator
    ): RedirectResponse {
        $cashier = $this->cashier();

        /*
         * Mode dikirim oleh form.
         * Jika tidak ada, otomatis dianggap reservasi manual.
         */
        $mode = $request->input('mode') === 'walk_in'
            ? 'walk_in'
            : 'reservation';

        $isWalkIn = $mode === 'walk_in';

        /*
         * Tanggal dan jam Walk-In tidak mengikuti input pengguna.
         * Server menentukan sendiri berdasarkan waktu Jakarta.
         */
        if ($isWalkIn) {
            $now = now('Asia/Jakarta');

            $request->merge([
                'reservation_date' => $now->toDateString(),
                'reservation_time' => $now->format('H:i'),
            ]);
        }

        $validated = $request->validate([
            'mode' => [
                'nullable',
                'in:reservation,walk_in',
            ],

            /*
             * Nama, telepon, dan jumlah tamu hanya untuk reservasi manual.
             * Walk-In tidak memakai data ini.
             */
            'customer_name' => [
                $isWalkIn ? 'nullable' : 'required',
                'string',
                'max:100',
            ],

            'customer_phone' => [
                $isWalkIn ? 'nullable' : 'required',
                'string',
                'max:20',
            ],

            'reservation_date' => [
                'required',
                'date',
                'after_or_equal:' . now('Asia/Jakarta')->toDateString(),
            ],

            /*
             * Batas jam 10:00 - 22:00 hanya berlaku untuk reservasi manual.
             * Walk-In boleh dibuat kapan saja.
             */
            'reservation_time' => [
                'required',
                'date_format:H:i',
            ],

            'guest_count' => [
                $isWalkIn ? 'nullable' : 'required',
                'integer',
                'min:1',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'table_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'table_ids.*' => [
                'required',
                'integer',
                'exists:restaurant_tables,id',
            ],

            'items' => [
                'nullable',
                'array',
            ],

            'items.*.menu_id' => [
                'nullable',
                'integer',
                'exists:menus,id',
            ],

            'items.*.quantity' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
                'max:150',
            ],

            'payment_method' => [
                $isWalkIn ? 'required' : 'nullable',
                'in:cash,qris',
            ],

            'cash_received' => [
                'nullable',
                'numeric',
                'min:0',
            ],
        ], [
            'customer_name.required' =>
            'Nama pelanggan wajib diisi.',

            'customer_phone.required' =>
            'Nomor telepon pelanggan wajib diisi.',

            'reservation_date.required' =>
            'Tanggal reservasi wajib diisi.',

            'reservation_date.after_or_equal' =>
            'Tanggal reservasi tidak boleh sebelum hari ini.',

            'reservation_time.required' =>
            'Jam reservasi wajib diisi.',

            'reservation_time.date_format' =>
            'Format jam reservasi tidak valid.',

            'reservation_time.before_or_equal' =>
            'Transaksi hanya bisa dilakukan sampai jam 22:00.',

            'guest_count.required' =>
            'Jumlah tamu wajib diisi.',

            'guest_count.integer' =>
            'Jumlah tamu harus berupa angka.',

            'guest_count.min' =>
            'Jumlah tamu minimal 1 orang.',

            'table_ids.required' =>
            'Kasir wajib memilih minimal satu meja.',

            'table_ids.min' =>
            'Kasir wajib memilih minimal satu meja.',

            'payment_method.required' =>
            'Metode pembayaran wajib dipilih.',

            'payment_method.in' =>
            'Metode pembayaran tidak valid.',

            'cash_received.numeric' =>
            'Uang diterima harus berupa angka.',
        ]);

        $items = collect(
            $request->input('items', [])
        )
            ->filter(
                fn($item): bool =>
                is_array($item)
                    && filled($item['menu_id'] ?? null)
            )
            ->map(
                fn($item): array => [
                    'menu_id' => (int) $item['menu_id'],

                    'quantity' => max(
                        1,
                        (int) ($item['quantity'] ?? 1)
                    ),

                    'notes' => filled($item['notes'] ?? null)
                        ? trim((string) $item['notes'])
                        : null,
                ]
            )
            ->values()
            ->all();

        if (empty($items)) {
            return back()
                ->withInput()
                ->withErrors([
                    'items' =>
                    'Kasir wajib memilih minimal satu menu.',
                ]);
        }

        try {
            $reservation = $reservationCreator->create([
                'customer_name' =>
                $isWalkIn
                    ? null
                    : $validated['customer_name'],

                'customer_phone' =>
                $isWalkIn
                    ? null
                    : $validated['customer_phone'],

                'reservation_date' =>
                $validated['reservation_date'],

                'reservation_time' =>
                $validated['reservation_time'],

                'guest_count' =>
                $isWalkIn
                    ? null
                    : $validated['guest_count'],

                'notes' =>
                $validated['notes'] ?? null,

                'table_ids' =>
                $validated['table_ids'],

                'items' =>
                $items,

                'order_type' =>
                $isWalkIn
                    ? Reservation::ORDER_TYPE_WALK_IN
                    : Reservation::ORDER_TYPE_RESERVATION,

                'created_by' =>
                $cashier->id,

                'payment_method' =>
                $isWalkIn
                    ? ($validated['payment_method'] ?? null)
                    : null,

                'cash_received' =>
                $isWalkIn
                    ? ($validated['cash_received'] ?? null)
                    : null,
            ]);
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->withErrors([
                    'reservation' =>
                    $exception->getMessage(),
                ]);
        } catch (Throwable $exception) {
            report($exception);
            return back()
                ->withInput()
                ->withErrors([
                    'reservation' =>
                    $isWalkIn
                        ? 'Pesanan Walk-In belum dapat diproses. Silakan coba lagi.'
                        : 'Reservasi manual belum dapat diproses. Silakan coba lagi.',
                ]);
        }

        return redirect()
            ->route(
                'kasir.reservasi.detail',
                $reservation
            )
            ->with(
                'success',
                $isWalkIn
                    ? 'Pesanan Walk-In berhasil dibuat.'
                    : 'Reservasi manual berhasil dibuat.'
            );
    }

    /**
     * Kasir: daftar semua meja beserta status saat ini.
     */
    public function tables(
        PengecekKetersediaanMeja $tableAvailabilityChecker
    ): View {
        $this->cashier();

        $tables = RestaurantTable::query()
            ->available()
            ->active()
            ->orderBy('table_number')
            ->get();

        $occupancy = $tableAvailabilityChecker->currentOccupancy($tables);

        return view('kasir.meja.index', compact('tables', 'occupancy'));
    }

    /**
     * Kasir menandai meja sudah kosong (pelanggan selesai).
     */
    public function releaseTable(
        RestaurantTable $restaurantTable,
        PengecekKetersediaanMeja $tableAvailabilityChecker
    ): RedirectResponse {
        $this->cashier();

        if ($tableAvailabilityChecker->release($restaurantTable)) {
            return back()->with(
                'success',
                $restaurantTable->displayName() . ' sudah tersedia.'
            );
        }

        return back()->withErrors([
            'reservation' =>
            $restaurantTable->displayName()
                . ' tidak sedang digunakan.',
        ]);
    }

    private function cashier(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User
                && $user->isKasir()
                && $user->isActive(),
            403
        );

        return $user;
    }
}
