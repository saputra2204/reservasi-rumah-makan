<?php

namespace App\Services;

use App\Models\PaymentRefund;
use App\Models\Reservation;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Memproses refund otomatis lewat Midtrans, dan beralih ke manual bila ditolak.
 */
class RefundMidtrans
{
    public function __construct(
        private readonly KlienApiMidtrans $client,
        private readonly PenyelesaianRefund $finalizer
    ) {}

    public function processPendingForReservation(
        Reservation $reservation
    ): void {
        $reservation->paymentRefunds()
            ->midtrans()
            ->pending()
            ->with('payment')
            ->each(fn(PaymentRefund $refund) => $this->process($refund));
    }

    public function processOutstanding(): int
    {
        $processed = 0;

        PaymentRefund::query()
            ->midtrans()
            ->outstanding()
            ->with('payment')
            ->chunkById(100, function ($refunds) use (&$processed): void {
                foreach ($refunds as $refund) {
                    $refund->isPending()
                        ? $this->process($refund)
                        : $this->synchronize($refund);

                    $processed++;
                }
            });

        return $processed;
    }

    public function process(PaymentRefund $refund): PaymentRefund
    {
        $refund->refresh();
        $refund->loadMissing('payment');

        if (! $refund->isPending() || ! $refund->isMidtrans()) {
            return $refund;
        }

        $refund->increment('attempt_count');
        $refund->update([
            'last_attempt_at' => now(),
        ]);

        try {
            $payment = $refund->payment;
            $reference = (string) (
                $payment->midtrans_transaction_id
                    ?: $payment->midtrans_order_id
            );

            if ($reference === '') {
                throw new RuntimeException(
                    'Referensi transaksi Midtrans tidak ditemukan.'
                );
            }

            $originalStatus = strtolower((string) (
                $payment->raw_response['transaction_status']
                    ?? ''
            ));

            if (in_array($originalStatus, ['capture', 'authorize'], true)) {
                $payload = $this->client->cancel($reference);

                if ($this->isSuccessful($payload, ['cancel'])) {
                    return $this->finalizer->complete(
                        refund: $refund,
                        rawResponse: $payload,
                        expectedChannel: PaymentRefund::CHANNEL_MIDTRANS
                    );
                }

                return $this->handleRejectedRequest($refund, $payload);
            }

            $payload = $this->client->refund($reference, [
                'refund_key' => $refund->refund_key,
                'amount' => (int) round((float) $refund->amount),
                'reason' => $refund->reason,
            ]);

            if (! $this->isSuccessful(
                $payload,
                ['refund', 'partial_refund']
            )) {
                if ((string) ($payload['status_code'] ?? '') === '406') {
                    $refund->update([
                        'status' => PaymentRefund::STATUS_PROCESSING,
                        'raw_response' => $payload,
                        'last_error' => null,
                    ]);

                    return $this->synchronize($refund);
                }

                return $this->handleRejectedRequest($refund, $payload);
            }

            if ($this->hasBankConfirmation($payload, $refund->refund_key)) {
                return $this->finalizer->complete(
                    refund: $refund,
                    rawResponse: $payload,
                    expectedChannel: PaymentRefund::CHANNEL_MIDTRANS
                );
            }

            $refund->update([
                'status' => PaymentRefund::STATUS_PROCESSING,
                'external_refund_id' => isset($payload['refund_chargeback_id'])
                    ? (string) $payload['refund_chargeback_id']
                    : $refund->external_refund_id,
                'last_error' => null,
                'raw_response' => $payload,
            ]);
        } catch (Throwable $exception) {
            Log::warning('Permintaan refund Midtrans gagal.', [
                'refund_id' => $refund->id,
                'message' => $exception->getMessage(),
            ]);

            $refund->update([
                'last_error' => $exception->getMessage(),
            ]);
        }

        return $refund->fresh();
    }

    public function synchronize(PaymentRefund $refund): PaymentRefund
    {
        $refund->refresh();
        $refund->loadMissing('payment');

        if (! $refund->isProcessing() || ! $refund->isMidtrans()) {
            return $refund;
        }

        try {
            $reference = (string) (
                $refund->payment->midtrans_transaction_id
                    ?: $refund->payment->midtrans_order_id
            );

            $payload = $this->client->status($reference);

            if ($this->hasBankConfirmation($payload, $refund->refund_key)) {
                return $this->finalizer->complete(
                    refund: $refund,
                    rawResponse: $payload,
                    expectedChannel: PaymentRefund::CHANNEL_MIDTRANS
                );
            }

            $refund->update([
                'last_attempt_at' => now(),
                'last_error' => null,
                'raw_response' => $payload,
            ]);
        } catch (Throwable $exception) {
            $refund->update([
                'last_attempt_at' => now(),
                'last_error' => $exception->getMessage(),
            ]);
        }

        return $refund->fresh();
    }

    private function handleRejectedRequest(
        PaymentRefund $refund,
        array $payload
    ): PaymentRefund {
        $httpStatus = (int) ($payload['_http_status'] ?? 0);

        if ($httpStatus >= 500) {
            $refund->update([
                'last_error' => $this->errorMessage($payload),
                'raw_response' => $payload,
            ]);

            return $refund->fresh();
        }

        $refund->update([
            'channel' => PaymentRefund::CHANNEL_MANUAL,
            'status' => PaymentRefund::STATUS_PENDING,
            'last_error' => $this->errorMessage($payload),
            'raw_response' => $payload,
        ]);

        return $refund->fresh();
    }

    private function isSuccessful(
        array $payload,
        array $statuses
    ): bool {
        return (string) ($payload['status_code'] ?? '') === '200'
            && in_array(
                strtolower((string) ($payload['transaction_status'] ?? '')),
                $statuses,
                true
            );
    }

    private function hasBankConfirmation(
        array $payload,
        string $refundKey
    ): bool {
        if (filled($payload['bank_confirmed_at'] ?? null)) {
            return true;
        }

        foreach (($payload['refunds'] ?? []) as $item) {
            if (
                (string) ($item['refund_key'] ?? '') === $refundKey
                && filled($item['bank_confirmed_at'] ?? null)
            ) {
                return true;
            }
        }

        return false;
    }

    private function errorMessage(array $payload): string
    {
        return (string) (
            $payload['status_message']
                ?? 'Refund Midtrans ditolak dan perlu diproses manual.'
        );
    }
}
