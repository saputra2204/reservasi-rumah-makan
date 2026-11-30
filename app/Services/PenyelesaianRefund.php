<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Menyelesaikan refund dan memperbarui status pembayaran terkait.
 */
class PenyelesaianRefund
{
    public function complete(
        PaymentRefund $refund,
        ?User $confirmedBy = null,
        ?array $rawResponse = null,
        ?string $expectedChannel = null
    ): PaymentRefund {
        return DB::transaction(function () use (
            $refund,
            $confirmedBy,
            $rawResponse,
            $expectedChannel
        ): PaymentRefund {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($refund->reservation_id);

            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($refund->payment_id);

            $refund = PaymentRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if (
                $expectedChannel !== null
                && $refund->channel !== $expectedChannel
            ) {
                throw new InvalidArgumentException(
                    'Metode penyelesaian refund tidak sesuai.'
                );
            }

            if (! $reservation->isCancelled()) {
                throw new InvalidArgumentException(
                    'Refund hanya dapat diselesaikan untuk reservasi yang dibatalkan.'
                );
            }

            if (! $refund->isCompleted()) {
                $refund->update([
                    'status' => PaymentRefund::STATUS_COMPLETED,
                    'confirmed_by' => $confirmedBy?->id,
                    'completed_at' => now(),
                    'last_error' => null,
                    'raw_response' => $rawResponse
                        ?? $refund->raw_response,
                ]);

                $payment->markAsRefunded(
                    $rawResponse
                        ?? $payment->raw_response
                );

                $reservation->update([
                    'paid_amount' => (float) $reservation
                        ->paidPayments()
                        ->sum('amount'),
                    'remaining_amount' => 0,
                ]);
            }

            return $refund->fresh([
                'payment',
                'reservation',
                'confirmedBy',
            ]);
        });
    }
}
