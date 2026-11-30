<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menandai reservasi dan pembayaran yang melewati batas waktu sebagai kedaluwarsa.
 */
class KedaluwarsaReservasi
{
    public function __construct(
        private readonly SinkronisasiPembayaranMidtrans $midtransPaymentService,
    ) {}

    public function expireOverdue(): int
    {
        $expiredCount = 0;

        Reservation::query()
            ->pendingPayment()
            ->whereNotNull(
                'payment_expires_at'
            )
            ->where(
                'payment_expires_at',
                '<=',
                now()
            )
            ->orderBy('id')
            ->chunkById(
                100,
                function (
                    $reservations
                ) use (&$expiredCount): void {
                    foreach (
                        $reservations
                        as $reservation
                    ) {
                        $freshReservation =
                            $this->expireIfNeeded(
                                $reservation
                            );

                        if (
                            $freshReservation
                            ->isExpired()
                        ) {
                            $expiredCount++;
                        }
                    }
                }
            );

        return $expiredCount;
    }

    public function expireIfNeeded(
        Reservation $reservation
    ): Reservation {
        $reservation->refresh();

        if (
            ! $reservation
                ->paymentWindowHasExpired()
        ) {
            return $reservation;
        }

        $payment = $reservation
            ->midtransPayments()
            ->latest('id')
            ->first();

        if ($payment) {
            try {
                $this->midtransPaymentService
                    ->synchronize($payment);

                $reservation->refresh();

                if (
                    ! $reservation
                        ->isPendingPayment()
                ) {
                    return $reservation;
                }
            } catch (Throwable $exception) {
                Log::info(
                    'Status Midtrans belum dapat disinkronkan saat kedaluwarsa.',
                    [
                        'reservation_id' =>
                        $reservation->id,

                        'message' =>
                        $exception->getMessage(),
                    ]
                );
            }

            try {
                $this->midtransPaymentService
                    ->expireRemote($payment);
            } catch (Throwable $exception) {
                Log::info(
                    'Transaksi Midtrans tidak dapat di-expire secara remote.',
                    [
                        'payment_id' =>
                        $payment->id,

                        'message' =>
                        $exception->getMessage(),
                    ]
                );
            }
        }

        return DB::transaction(
            function () use (
                $reservation
            ): Reservation {
                $lockedReservation =
                    Reservation::query()
                    ->lockForUpdate()
                    ->findOrFail(
                        $reservation->id
                    );

                if (
                    ! $lockedReservation
                        ->paymentWindowHasExpired()
                ) {
                    return $lockedReservation;
                }

                $lockedReservation
                    ->payments()
                    ->where(
                        'payment_provider',
                        Payment::PROVIDER_MIDTRANS
                    )
                    ->whereIn('status', [
                        Payment::STATUS_PENDING,
                        Payment::STATUS_FAILED,
                    ])
                    ->update([
                        'status' =>
                        Payment::STATUS_EXPIRED,

                        'updated_at' => now(),
                    ]);

                $lockedReservation
                    ->markAsExpired();

                return $lockedReservation
                    ->fresh(['payments']);
            }
        );
    }
}
