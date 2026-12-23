<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use App\Models\Reservation;
use App\Models\RestaurantSetting;
use App\Models\User;
use App\Services\RefundMidtrans;
use App\Services\PembayaranMidtrans;
use App\Services\PembatalanReservasi;
use App\Services\PelunasanReservasi;
use App\Services\PengecekKetersediaanMeja;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

/**
 * Kasir: dashboard, detail, struk, pelunasan, dan pembatalan reservasi.
 */
class KasirReservasiController extends Controller
{
    public function index(Request $request, PengecekKetersediaanMeja $tableAvailabilityChecker): View
    {
        $this->kasir();

        $today = now('Asia/Jakarta')->toDateString();
        $tanggal = $request->query('tanggal');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $tanggal)) {
            $tanggal = null;
        }

        /*
         * Dashboard menampilkan:
         *
         * - Semua transaksi yang masih aktif / accepted.
         * - Transaksi yang sudah selesai hari ini agar Kasir
         *   masih mudah membuka detail dan mencetak struk.
         *
         * Berlaku untuk:
         * - reservation
         * - walk_in
         */
        $reservations = Reservation::query()
            ->where(function (Builder $query) use ($today): void {
                $query
                    ->where(
                        'status',
                        Reservation::STATUS_ACCEPTED
                    )
                    ->orWhere(function (Builder $query) use ($today): void {
                        $query
                            ->where(
                                'status',
                                Reservation::STATUS_COMPLETED
                            )
                    ->where(function (Builder $query) use ($today): void {
                        $query
                            ->whereDate('completed_at', $today)
                            ->orWhereDate('reservation_date', '>=', $today);
                    });
                    });
            })
            ->when($tanggal, fn(Builder $query) => $query->where(function (Builder $q) use ($tanggal): void {
                $q->where('order_type', Reservation::ORDER_TYPE_WALK_IN)
                    ->orWhereDate('reservation_date', $tanggal);
            }))
            ->with([
                'restaurantTables:id,table_number,capacity',

                'items:id,reservation_id,menu_name,unit_price,quantity,subtotal',
            ])
            ->orderBy('reservation_date')
            ->orderBy('reservation_time')
            ->limit(50)
            ->get();

        // Dipisah agar dashboard menampilkan dua tabel: Walk-In dan Reservasi.
        $walkIns = $reservations
            ->filter(fn (Reservation $reservation): bool => $reservation->isWalkIn())
            ->values();

        $reservationList = $reservations
            ->reject(fn (Reservation $reservation): bool => $reservation->isWalkIn())
            ->values();

        /*
         * Statistik hari ini.
         *
         * Reservasi dan Walk-In sama-sama dihitung sebagai
         * transaksi MYCI.
         */
        $reservationStats = [
            'today' => Reservation::query()
                ->whereDate(
                    'reservation_date',
                    $today
                )
                ->whereIn('status', [
                    Reservation::STATUS_ACCEPTED,
                    Reservation::STATUS_COMPLETED,
                ])
                ->count(),

            /*
             * Active hanya STATUS_ACCEPTED.
             * STATUS_COMPLETED sudah bukan transaksi aktif.
             */
            'active' => Reservation::query()
                ->where(
                    'status',
                    Reservation::STATUS_ACCEPTED
                )
                ->count(),

            /*
             * Selesai pada hari ini berdasarkan completed_at.
             */
            'completed' => Reservation::query()
                ->completed()
                ->whereDate(
                    'completed_at',
                    $today
                )
                ->count(),

            /*
             * Pembatalan untuk jadwal hari ini.
             */
            'cancelled' => Reservation::query()
                ->cancelled()
                ->whereDate(
                    'reservation_date',
                    $today
                )
                ->count(),

            /*
             * Disiapkan agar dashboard dapat menampilkan
             * jumlah Reservasi dan Walk-In secara terpisah.
             */
            'reservation_today' => Reservation::query()
                ->where(
                    'order_type',
                    Reservation::ORDER_TYPE_RESERVATION
                )
                ->whereDate(
                    'reservation_date',
                    $today
                )
                ->whereIn('status', [
                    Reservation::STATUS_ACCEPTED,
                    Reservation::STATUS_COMPLETED,
                ])
                ->count(),

            'walk_in_today' => Reservation::query()
                ->where(
                    'order_type',
                    Reservation::ORDER_TYPE_WALK_IN
                )
                ->whereDate(
                    'reservation_date',
                    $today
                )
                ->whereIn('status', [
                    Reservation::STATUS_ACCEPTED,
                    Reservation::STATUS_COMPLETED,
                ])
                ->count(),
        ];

        $tableAlerts = $tableAvailabilityChecker->tableAlerts();

        return view(
            'kasir.dashboard',
            compact(
                'reservations',
                'tanggal',
                'walkIns',
                'reservationList',
                'reservationStats',
                'tableAlerts'
            )
        );
    }

    public function show(
        Reservation $reservation
    ): View {
        $this->kasir();

        $reservation->load([
            'restaurantTables',
            'items',
            'payments',
            'promo',
            'cancelledBy',
            'paymentRefunds.payment',
            'paymentRefunds.requestedBy',
            'paymentRefunds.confirmedBy',
        ]);

        $cancellationCutoffAt =
            $reservation->cancellationCutoffAt();

        $cancellationAllowed =
            $reservation->canBeCancelledAt();

        $promos = Promo::query()
            ->active()
            ->orderBy('name')
            ->get();

        return view(
            'kasir.reservasi.detail',
            compact(
                'reservation',
                'promos',
                'cancellationCutoffAt',
                'cancellationAllowed'
            )
        );
    }

    public function settle(
        Request $request,
        Reservation $reservation,
        PembayaranMidtrans $midtrans,
        PelunasanReservasi $settlementService
    ): RedirectResponse {
        $cashier = $this->kasir();

        $validated = $request->validate([
            'payment_method' => [
                'required',
                'string',
                'in:cash,transfer,qris',
            ],

            'promo_id' => [
                'nullable',
                'integer',
                'exists:promos,id',
            ],
        ], [
            'payment_method.required' =>
            'Metode pembayaran wajib dipilih.',

            'payment_method.in' =>
            'Metode pembayaran tidak valid.',

            'promo_id.exists' =>
            'Promo tidak valid.',
        ]);

        $promo = ! empty($validated['promo_id'])
            ? Promo::find($validated['promo_id'])
            : null;

        try {
            $reservation = $midtrans->expireIfNeeded(
                $reservation
            );

            $settlementService->settle(
                reservation: $reservation,
                processedBy: $cashier,
                paymentMethod: $validated['payment_method'],
                promo: $promo
            );
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->withErrors([
                    'settlement' =>
                    $exception->getMessage(),
                ]);
        } catch (Throwable) {
            return back()
                ->withInput()
                ->withErrors([
                    'settlement' =>
                    'Pelunasan belum dapat diproses.',
                ]);
        }

        $message = $reservation->isWalkIn()
            ? 'Pesanan Walk-In berhasil diselesaikan.'
            : 'Reservasi berhasil diselesaikan.';

        return redirect()
            ->route(
                'kasir.reservasi.detail',
                $reservation
            )
            ->with(
                'success',
                $message
            );
    }

    public function cancel(
        Request $request,
        Reservation $reservation,
        PembatalanReservasi $cancellationService,
        PembayaranMidtrans $midtrans,
        RefundMidtrans $refundService
    ): RedirectResponse {
        $cashier = $this->kasir();

        $validated = $request->validate([
            'cancellation_reason' => [
                'required',
                'string',
                'max:500',
            ],

            'whatsapp_confirmed' => [
                'required',
                'accepted',
            ],
        ], [
            'cancellation_reason.required' =>
            'Alasan pembatalan wajib diisi.',

            'cancellation_reason.max' =>
            'Alasan maksimal 500 karakter.',

            'whatsapp_confirmed.required' =>
            'Percakapan WhatsApp pelanggan wajib diverifikasi.',

            'whatsapp_confirmed.accepted' =>
            'Percakapan WhatsApp pelanggan wajib diverifikasi.',
        ]);

        try {
            $reservation = $cancellationService->cancel(
                reservation: $reservation,
                cashier: $cashier,
                reason: $validated['cancellation_reason'],
                whatsAppConfirmed: true
            );

            $midtrans->cancelPendingForReservation(
                $reservation
            );

            $refundService->processPendingForReservation(
                $reservation
            );
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->withErrors([
                    'cancellation_reason' =>
                    $exception->getMessage(),
                ]);
        } catch (Throwable) {
            return back()
                ->withInput()
                ->withErrors([
                    'cancellation_reason' =>
                    'Reservasi belum dapat dibatalkan.',
                ]);
        }

        return redirect()
            ->route(
                'kasir.reservasi.detail',
                $reservation
            )
            ->with(
                'success',
                'Reservasi dibatalkan. Refund dibuat sesuai pembayaran yang diterima.'
            );
    }

    public function receipt(
        Reservation $reservation
    ): View {
        $this->kasir();

        $reservation->load([
            'restaurantTables',
            'items',
        ]);

        $setting = RestaurantSetting::main();

        return view(
            'kasir.reservasi.struk',
            compact(
                'reservation',
                'setting'
            )
        );
    }

    private function kasir(): User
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