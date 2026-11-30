<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Membuat pembayaran pelunasan lewat Midtrans untuk reservasi yang sudah ada.
 */
final class PembuatPelunasanMidtrans
{
    public function create(Reservation $reservation): Payment
    {
        return DB::transaction(function () use ($reservation): Payment {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->id);

            $this->validateReservation($reservation);

            $reservation
                ->settlementPayments()
                ->where(
                    'payment_provider',
                    Payment::PROVIDER_MIDTRANS
                )
                ->pending()
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->update([
                    'status' => Payment::STATUS_EXPIRED,
                ]);

            $activePayment = $reservation
                ->settlementPayments()
                ->where(
                    'payment_provider',
                    Payment::PROVIDER_MIDTRANS
                )
                ->pending()
                ->where('expires_at', '>', now())
                ->latest('id')
                ->first();

            if ($activePayment) {
                return $activePayment;
            }

            $attempt = $reservation
                ->settlementPayments()
                ->where(
                    'payment_provider',
                    Payment::PROVIDER_MIDTRANS
                )
                ->count() + 1;

            return $reservation->payments()->create([
                'payment_type' => Payment::TYPE_SETTLEMENT,
                'payment_provider' => Payment::PROVIDER_MIDTRANS,
                'midtrans_order_id' => sprintf(
                    'MYCI-SETTLE-%s-%02d',
                    $reservation->reservation_code,
                    $attempt
                ),
                'amount' => $reservation->remaining_amount,
                'status' => Payment::STATUS_PENDING,
                'expires_at' => now()->addMinutes(
                    $reservation->payment_timeout_minutes_snapshot
                ),
            ]);
        });
    }

    private function validateReservation(
        Reservation $reservation
    ): void {
        if ($reservation->isCancelled()) {
            throw new InvalidArgumentException(
                'Reservasi yang dibatalkan tidak dapat dilunasi.'
            );
        }

        if ($reservation->isCompleted()) {
            throw new InvalidArgumentException(
                'Reservasi sudah dibayar lunas.'
            );
        }

        if (! $reservation->isAccepted()) {
            throw new InvalidArgumentException(
                'DP reservasi harus berhasil sebelum pelunasan.'
            );
        }

        if ((float) $reservation->remaining_amount <= 0) {
            throw new InvalidArgumentException(
                'Tidak ada sisa pembayaran reservasi.'
            );
        }
    }
}
