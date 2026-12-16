<?php

namespace App\Http\Controllers;

use App\Services\PengecekKetersediaanMeja;
use App\Models\RestaurantSetting;
use App\Models\Menu;
use App\Models\Reservation;
use App\Services\PembayaranMidtrans;
use App\Services\PembuatUrlReservasiPublik;
use App\Services\PembuatReservasi;
use App\Services\PembuatPelunasanMidtrans;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

/**
 * Pelanggan: formulir reservasi, simpan reservasi, dan detail/nota reservasi.
 */
class ReservasiPublikController extends Controller
{
    public function formulir(Request $request, PengecekKetersediaanMeja $tableAvailabilityChecker)
    {
        $setting = RestaurantSetting::main();

        $selectedDate = $request->query('reservation_date');
        $selectedTime = $request->query('reservation_time');
        $isSlotSelected = filled($selectedDate) && filled($selectedTime);
        $isWithinBusinessHours = ! $isSlotSelected
            || RestaurantSetting::isOpenAt((string) $selectedDate, (string) $selectedTime);

        $tables = ($isSlotSelected && $isWithinBusinessHours)
            ? $tableAvailabilityChecker->availableTablesForSlot($selectedDate, $selectedTime)
            : collect();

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

        $reservationDurationMinutes = PengecekKetersediaanMeja::RESERVATION_DURATION_MINUTES;

        return view('publik.reservasi', compact(
            'setting',
            'tables',
            'favoriteMenus',
            'otherMenus',
            'selectedDate',
            'selectedTime',
            'isWithinBusinessHours',
            'isSlotSelected',
            'reservationDurationMinutes'
        ));
    }

    public function store(
        Request $request,
        PembuatReservasi $creator,
        PembuatUrlReservasiPublik $publicUrls
    ): RedirectResponse {
        $validated = $request->validate([
            'customer_name' => [
                'required',
                'string',
                'max:100',
            ],

            'customer_phone' => [
                'required',
                'string',
                'max:20',
            ],

            'reservation_date' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'reservation_time' => [
                'required',
                'date_format:H:i',
            ],

            'guest_count' => [
                'required',
                'integer',
                'min:1',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'payment_option' => [
                'required',
                Rule::in(Reservation::paymentOptions()),
            ],

            'table_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'table_ids.*' => [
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
        ],);

        $items = collect(
            $request->input('items', [])
        )
            ->filter(
                fn($item) =>
                is_array($item)
                    && filled(
                        $item['menu_id']
                            ?? null
                    )
            )

            ->map(
                fn($item) => [
                    'menu_id' =>
                    (int) $item['menu_id'],

                    'quantity' =>
                    max(
                        1,
                        (int) (
                            $item['quantity']
                            ?? 1
                        )
                    ),

                    'notes' =>
                    filled($item['notes'] ?? null)
                        ? trim((string) $item['notes'])
                        : null,
                ]
            )

            ->values()
            ->all();

        if ($items === []) {
            return back()
                ->withInput()
                ->withErrors([
                    'items' =>
                    'Pilih minimal satu menu.',
                ]);
        }

        try {
            $reservation = $creator->create([
                ...$validated,

                'items' =>
                $items,

                'online_payment' =>
                true,

                'payment_option' =>
                $validated['payment_option'],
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
                    'Reservasi belum dapat diproses.',
                ]);
        }

        return redirect()
            ->to(
                $publicUrls->show($reservation)
            )
            ->with(
                'success',
                'Reservasi dibuat. Selesaikan pembayaran dalam '
                    . $reservation->payment_timeout_minutes_snapshot
                    . ' menit.'
            );
    }

    public function show(
        Reservation $reservation,
        PembayaranMidtrans $midtrans,
        PembuatUrlReservasiPublik $publicUrls
    ): View {
        $reservation = $midtrans->expireIfNeeded(
            $reservation
        );

        $snapToken = null;
        $paymentError = null;

        $payment = (
            $reservation->isPendingPayment()
            || $reservation->isAccepted()
        )
            ? $reservation
                ->midtransPayments()
                ->pending()
                ->latest('id')
                ->first()
            : null;

        if ($payment) {
            try {
                $snapToken = $midtrans->createSnapToken(
                    $reservation,
                    $payment
                );
            } catch (Throwable $exception) {
                report($exception);

                $paymentError =
                    $exception->getMessage();
            }
        }

        $reservation->load([
            'restaurantTables',
            'items',
            'payments',
            'paymentRefunds.payment',
            'promo',
        ]);

        return view(
            'publik.reservasi-detail',
            [
                'reservation' =>
                $reservation,

                'snapToken' =>
                $snapToken,

                'paymentError' =>
                $paymentError,

                'payment' =>
                $payment,

                'paymentSyncUrl' =>
                $publicUrls->paymentSync($reservation),

                'paymentStatusUrl' =>
                $publicUrls->paymentStatus($reservation),

                'settlementCreateUrl' =>
                $publicUrls->settlementCreate($reservation),

                'snapJsUrl' =>
                $midtrans->snapJsUrl(),

                'midtransClientKey' =>
                (string) config(
                    'midtrans.client_key'
                ),
            ]
        );
    }

    public function createMidtransSettlement(
        Reservation $reservation,
        PembayaranMidtrans $midtrans,
        PembuatPelunasanMidtrans $creator,
        PembuatUrlReservasiPublik $publicUrls
    ): RedirectResponse {
        $reservation = $midtrans->expireIfNeeded(
            $reservation
        );

        try {
            $creator->create($reservation);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->to($publicUrls->show($reservation))
                ->withErrors([
                    'payment' => $exception->getMessage(),
                ]);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->to($publicUrls->show($reservation))
                ->withErrors([
                    'payment' =>
                    'Pelunasan Midtrans belum dapat dibuat.',
                ]);
        }

        return redirect()
            ->to($publicUrls->show($reservation))
            ->with(
                'success',
                'Pelunasan dibuat. Selesaikan pembayaran dalam '
                    . $reservation->payment_timeout_minutes_snapshot
                    . ' menit.'
            );
    }
}
