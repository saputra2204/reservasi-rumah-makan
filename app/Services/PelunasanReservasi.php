<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Promo;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Proses pelunasan reservasi oleh kasir (tunai atau non-tunai).
 */
class PelunasanReservasi
{
    public function settle(
        Reservation $reservation,
        User $processedBy,
        string $paymentMethod,
        ?Promo $promo = null
    ): Reservation {
        $this->validateProcessor($processedBy);
        $this->validatePaymentMethod($paymentMethod);

        return DB::transaction(function () use ($reservation, $processedBy, $paymentMethod, $promo): Reservation {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->id);

            $this->validateReservation($reservation);

            $hasActiveMidtransSettlement = $reservation
                ->settlementPayments()
                ->where(
                    'payment_provider',
                    Payment::PROVIDER_MIDTRANS
                )
                ->pending()
                ->where(function ($query): void {
                    $query
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->exists();

            if ($hasActiveMidtransSettlement) {
                throw new InvalidArgumentException(
                    'Pelunasan Midtrans masih aktif. Selesaikan atau tunggu hingga waktunya habis.'
                );
            }

            $promoAmount = 0;

            if ($promo) {
                if (! $promo->isActive()) {
                    throw new InvalidArgumentException('Promo tidak aktif.');
                }

                $promoAmount = $promo->calculateDiscount((float) $reservation->subtotal_amount);
            }

            $totalAmount = max(0, (float) $reservation->subtotal_amount - $promoAmount);

            $alreadyPaidAmount = (float) $reservation->paidPayments()->sum('amount');

            $settlementAmount = max(0, $totalAmount - $alreadyPaidAmount);

            if ($settlementAmount <= 0) {
                $reservation->update([
                    'promo_id' => $promo?->id,
                    'promo_amount' => $promoAmount,
                    'total_amount' => $totalAmount,
                    'paid_amount' => $alreadyPaidAmount,
                    'remaining_amount' => 0,
                    'status' => Reservation::STATUS_COMPLETED,
                ]);

                return $reservation->fresh([
                    'promo',
                    'payments',
                    'paidPayments',
                ]);
            }

            $reservation->payments()->create([
                'payment_type' => Payment::TYPE_SETTLEMENT,
                'payment_method' => $paymentMethod,
                'payment_provider' => null,
                'midtrans_order_id' => null,
                'midtrans_transaction_id' => null,
                'amount' => $settlementAmount,
                'status' => Payment::STATUS_PAID,
                'paid_at' => now(),
                'processed_by' => $processedBy->id,
                'raw_response' => null,
            ]);

            $paidAmount = (float) $reservation->paidPayments()->sum('amount');
            $remainingAmount = max(0, $totalAmount - $paidAmount);

            $reservation->update([
                'promo_id' => $promo?->id,
                'promo_amount' => $promoAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'status' => $remainingAmount <= 0
                    ? Reservation::STATUS_COMPLETED
                    : $reservation->status,
            ]);

            return $reservation->fresh([
                'promo',
                'payments',
                'paidPayments',
            ]);
        });
    }

    private function validateProcessor(User $processedBy): void
    {
        if (! $processedBy->isActive()) {
            throw new InvalidArgumentException('User pemroses tidak aktif.');
        }

        if (! $processedBy->isAdmin() && ! $processedBy->isKasir()) {
            throw new InvalidArgumentException('Pelunasan hanya boleh diproses oleh Admin atau Kasir.');
        }
    }

    private function validateReservation(Reservation $reservation): void
    {
        if ($reservation->isCancelled()) {
            throw new InvalidArgumentException('Reservasi yang sudah dibatalkan tidak dapat dilunasi.');
        }

        if ($reservation->isCompleted()) {
            throw new InvalidArgumentException('Reservasi sudah selesai.');
        }

        if (! $reservation->isAccepted()) {
            throw new InvalidArgumentException(
                'Hanya reservasi yang sudah dikonfirmasi yang dapat dilunasi.'
            );
        }
    }

    private function validatePaymentMethod(string $paymentMethod): void
    {
        if (blank($paymentMethod)) {
            throw new InvalidArgumentException('Metode pembayaran pelunasan wajib diisi.');
        }
    }
}
