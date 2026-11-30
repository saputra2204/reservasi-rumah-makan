<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Mengubah status pembayaran dan reservasi sesuai status dari Midtrans (paid, pending, expired, refunded).
 */
class PenangananStatusPembayaranMidtrans
{
    public function __construct(
        private readonly PembuatRefund $refundCreator,
        private readonly PenyelesaianRefund $refundFinalizer
    ) {}

    public function handle(
        Payment $payment,
        array $payload
    ): Payment {
        $status = strtolower((string) (
            $payload['transaction_status'] ?? ''
        ));

        if ($status === '') {
            throw new InvalidArgumentException(
                'Status transaksi Midtrans tidak ditemukan.'
            );
        }

        return DB::transaction(function () use (
            $payment,
            $payload,
            $status
        ): Payment {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($payment->reservation_id);

            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($status === 'capture') {
                $fraudStatus = strtolower((string) (
                    $payload['fraud_status'] ?? 'accept'
                ));

                $status = match ($fraudStatus) {
                    'accept' => 'settlement',
                    'challenge' => 'pending',
                    default => 'deny',
                };
            }

            match ($status) {
                'settlement' =>
                $this->paid($payment, $reservation, $payload),

                'pending' =>
                $this->pending($payment, $payload),

                'expire', 'cancel' =>
                $this->expired($payment, $reservation, $payload),

                'deny', 'failure' =>
                $payment->markAsFailed($payload),

                'refund', 'partial_refund' =>
                $this->refunded($payment, $reservation, $payload),

                default =>
                throw new InvalidArgumentException(
                    "Status Midtrans tidak dikenali: {$status}."
                ),
            };

            return $payment->fresh([
                'reservation',
                'paymentRefund',
            ]);
        });
    }

    private function paid(
        Payment $payment,
        Reservation $reservation,
        array $payload
    ): void {
        $receivedAmount = (float) (
            $payload['gross_amount'] ?? $payment->amount
        );

        if (
            abs(
                $receivedAmount - (float) $payment->amount
            ) > 0.01
        ) {
            throw new InvalidArgumentException(
                'Nominal pembayaran Midtrans tidak sesuai.'
            );
        }

        $payment->markAsPaid(
            $payload['transaction_id'] ?? null,
            $payload['payment_type'] ?? null,
            $payload
        );

        $paidAmount = (float) $reservation
            ->paidPayments()
            ->sum('amount');

        /*
         * Jika pembayaran masuk setelah reservasi dibatalkan,
         * reservasi tetap cancelled dan pembayaran diproses refund.
         */
        if ($reservation->isCancelled()) {
            $reservation->update([
                'paid_amount' => $paidAmount,
                'remaining_amount' => 0,
            ]);

            $this->refundCreator->create(
                $reservation,
                $payment,
                $reservation->cancelledBy()->first()
            );

            return;
        }

        $remainingAmount = max(
            0,
            (float) $reservation->total_amount - $paidAmount
        );

        /*
         * Tentukan status reservasi setelah pembayaran berhasil.
         *
         * DP berhasil:
         * pending_payment -> accepted
         *
         * Full / pelunasan berhasil:
         * accepted -> completed
         */
        $newStatus = $payment->reservationStatusAfterSuccess(
            $remainingAmount
        );

        $reservation->update([
            'status' => $newStatus,
            'payment_expires_at' => null,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,

            /*
             * completed_at hanya diisi saat reservasi benar-benar
             * menjadi completed.
             *
             * Jika webhook Midtrans masuk lagi, waktu selesai lama
             * tetap dipertahankan.
             */
            'completed_at' =>
            $newStatus === Reservation::STATUS_COMPLETED
                ? (
                    $reservation->completed_at
                    ?? now('Asia/Jakarta')
                )
                : $reservation->completed_at,
        ]);
    }

    private function pending(
        Payment $payment,
        array $payload
    ): void {
        if (
            $payment->isPaid()
            || $payment->isExpired()
            || $payment->isRefunded()
        ) {
            return;
        }

        $payment->update([
            'status' => Payment::STATUS_PENDING,

            'midtrans_transaction_id' =>
            $payload['transaction_id']
                ?? $payment->midtrans_transaction_id,

            'payment_method' =>
            $payload['payment_type']
                ?? $payment->payment_method,

            'raw_response' => $payload,
        ]);
    }

    private function expired(
        Payment $payment,
        Reservation $reservation,
        array $payload
    ): void {
        $payment->markAsExpired($payload);

        if ($reservation->isPendingPayment()) {
            $reservation->update([
                'status' => Reservation::STATUS_EXPIRED,
            ]);
        }
    }

    private function refunded(
        Payment $payment,
        Reservation $reservation,
        array $payload
    ): void {
        $refund = $payment->paymentRefund()->first();

        if (
            $refund === null
            && $reservation->isCancelled()
            && $payment->isPaid()
        ) {
            $refund = $this->refundCreator->create(
                $reservation,
                $payment,
                $reservation->cancelledBy()->first()
            );
        }

        if ($refund === null) {
            $payment->markAsRefunded($payload);

            return;
        }

        $refundPayload = $this->matchingRefundPayload(
            $payload,
            $refund->refund_key
        );

        $confirmed = filled(
            $refundPayload['bank_confirmed_at']
                ?? $payload['bank_confirmed_at']
                ?? null
        );

        $confirmedAmount = (float) (
            $refundPayload['refund_amount']
            ?? $payload['refund_amount']
            ?? 0
        );

        if (
            $confirmed
            && $confirmedAmount + 0.01 >= (float) $refund->amount
        ) {
            $this->refundFinalizer->complete(
                refund: $refund,
                rawResponse: $payload,
                expectedChannel: PaymentRefund::CHANNEL_MIDTRANS
            );

            return;
        }

        $refund->update([
            'status' => PaymentRefund::STATUS_PROCESSING,
            'last_error' => null,
            'raw_response' => $payload,
        ]);
    }

    private function matchingRefundPayload(
        array $payload,
        string $refundKey
    ): array {
        foreach (($payload['refunds'] ?? []) as $item) {
            if (
                (string) ($item['refund_key'] ?? '')
                === $refundKey
            ) {
                return $item;
            }
        }

        if (
            (string) ($payload['refund_key'] ?? '')
            === $refundKey
        ) {
            return $payload;
        }

        return [];
    }
}
