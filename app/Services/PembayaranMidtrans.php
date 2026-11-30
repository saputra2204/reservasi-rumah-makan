<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use RuntimeException;
use Throwable;

/**
 * Dipakai controller: membuat Snap token, sinkron status, menangani notifikasi, dan kedaluwarsa pembayaran Midtrans.
 */
class PembayaranMidtrans
{
    public function __construct(
        private readonly PenangananStatusPembayaranMidtrans $statusHandler,
        private readonly KlienApiMidtrans $apiClient
    ) {}

    public function createSnapToken(
        Reservation $reservation,
        Payment $payment
    ): string {
        $reservation->refresh();
        $payment->refresh();

        if (
            $payment->reservation_id !== $reservation->id
            || ! $payment->isMidtrans()
            || ! $payment->isPending()
        ) {
            throw new RuntimeException(
                'Transaksi Midtrans tidak tersedia.'
            );
        }

        if (
            $payment->isSettlement()
                ? ! $reservation->isAccepted()
                : ! $reservation->isPendingPayment()
        ) {
            throw new RuntimeException(
                'Status reservasi tidak dapat dibayar melalui Midtrans.'
            );
        }

        $expiresAt = $payment->expires_at
            ?? $reservation->payment_expires_at;

        if (
            $expiresAt === null
            || $expiresAt->lessThanOrEqualTo(now())
        ) {
            throw new RuntimeException(
                'Waktu pembayaran reservasi sudah habis.'
            );
        }

        if (filled($payment->snap_token)) {
            return (string) $payment->snap_token;
        }

        $this->configure();

        $remainingSeconds = now()->diffInSeconds(
            $expiresAt,
            false
        );

        $remainingMinutes = max(
            1,
            (int) ceil(
                $remainingSeconds / 60
            )
        );

        $token = Snap::getSnapToken([
            'transaction_details' => [
                'order_id' =>
                $payment->midtrans_order_id,

                'gross_amount' =>
                (int) round(
                    (float) $payment->amount
                ),
            ],

            'customer_details' => [
                'first_name' =>
                $reservation->customer_name,

                'phone' =>
                $reservation->customer_phone,
            ],

            'expiry' => [
                'start_time' =>
                now()->format(
                    'Y-m-d H:i:s O'
                ),

                'unit' =>
                'minutes',

                'duration' =>
                $remainingMinutes,
            ],
        ]);

        $payment->update([
            'snap_token' => $token,
        ]);

        return $token;
    }

    public function sync(
        Payment $payment
    ): Payment {
        $this->configure();

        $response = Transaction::status(
            $payment->midtrans_order_id
        );

        $payload = json_decode(
            json_encode(
                $response,
                JSON_THROW_ON_ERROR
            ),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        return $this->statusHandler->handle(
            $payment,
            $payload
        );
    }

    public function cancelPendingForReservation(
        Reservation $reservation
    ): void {
        $reservation->midtransPayments()
            ->pending()
            ->get()
            ->each(fn(Payment $payment) => $this->cancelPending($payment));
    }

    public function cancelPendingForCancelledReservations(): int
    {
        $processed = 0;

        Payment::query()
            ->where('payment_provider', Payment::PROVIDER_MIDTRANS)
            ->pending()
            ->whereHas(
                'reservation',
                fn($query) => $query->cancelled()
            )
            ->chunkById(100, function ($payments) use (&$processed): void {
                foreach ($payments as $payment) {
                    $this->cancelPending($payment);
                    $processed++;
                }
            });

        return $processed;
    }

    private function cancelPending(Payment $payment): void
    {
        $reference = (string) (
            $payment->midtrans_transaction_id
                ?: $payment->midtrans_order_id
        );

        if ($reference === '') {
            Log::warning('Midtrans cancellation skipped without reference.', [
                'payment_id' => $payment->id,
            ]);

            return;
        }

        try {
            $payload = $this->apiClient->cancel($reference);

            if (filled($payload['transaction_status'] ?? null)) {
                $this->statusHandler->handle($payment, $payload);

                return;
            }

            $this->sync($payment);
        } catch (Throwable $exception) {
            Log::warning('Pembatalan transaksi Midtrans gagal.', [
                'payment_id' => $payment->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    public function handleNotification(
        array $payload
    ): Payment {
        $payment = Payment::query()
            ->where(
                'midtrans_order_id',
                $payload['order_id'] ?? null
            )
            ->firstOrFail();

        return $this->statusHandler->handle(
            $payment,
            $payload
        );
    }

    public function validSignature(
        array $payload
    ): bool {
        $orderId = (string) (
            $payload['order_id']
            ?? ''
        );

        $statusCode = (string) (
            $payload['status_code']
            ?? ''
        );

        $grossAmount = (string) (
            $payload['gross_amount']
            ?? ''
        );

        $signature = (string) (
            $payload['signature_key']
            ?? ''
        );

        $serverKey = (string) config(
            'midtrans.server_key'
        );

        if (
            $orderId === ''
            || $statusCode === ''
            || $grossAmount === ''
            || $signature === ''
            || $serverKey === ''
        ) {
            return false;
        }

        $expected = hash(
            'sha512',

            $orderId
                . $statusCode
                . $grossAmount
                . $serverKey
        );

        return hash_equals(
            $expected,
            $signature
        );
    }

    public function expireIfNeeded(
        Reservation $reservation
    ): Reservation {
        $reservation->refresh();

        $payment = $reservation
            ->midtransPayments()
            ->pending()
            ->latest('id')
            ->first();

        if (! $payment) {
            if (! $reservation->paymentWindowExpired()) {
                return $reservation;
            }

            return $this->expireLocally(
                $reservation,
                $reservation
                    ->midtransPayments()
                    ->latest('id')
                    ->first()
            );
        }

        $paymentExpired = $payment->paymentWindowExpired()
            || (
                $payment->expires_at === null
                && $reservation->paymentWindowExpired()
            );

        if (! $paymentExpired) {
            return $reservation;
        }

        try {
            $this->sync($payment);

            $payment->refresh();
            $reservation->refresh();

            if (
                ! $payment->isPending()
                && ! $reservation->isPendingPayment()
            ) {
                return $reservation;
            }
        } catch (Throwable $exception) {
            Log::warning(
                'Gagal sinkronisasi Midtrans saat kedaluwarsa.',
                [
                    'payment_id' => $payment->id,
                    'message' => $exception->getMessage(),
                ]
            );
        }

        return $this->expireLocally(
            $reservation,
            $payment
        );
    }

    public function expireOverdue(): int
    {
        $count = 0;

        Payment::query()
            ->where(
                'payment_provider',
                Payment::PROVIDER_MIDTRANS
            )
            ->pending()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->with('reservation')

            ->chunkById(
                100,
                function (
                    $payments
                ) use (&$count): void {
                    foreach (
                        $payments
                        as $payment
                    ) {
                        $this->expireIfNeeded(
                            $payment->reservation
                        );

                        if ($payment->fresh()->isExpired()) {
                            $count++;
                        }
                    }
                }
            );

        Reservation::query()
            ->pendingPayment()
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<=', now())
            ->chunkById(
                100,
                function ($reservations) use (&$count): void {
                    foreach ($reservations as $reservation) {
                        if (
                            $this
                                ->expireIfNeeded($reservation)
                                ->isExpired()
                        ) {
                            $count++;
                        }
                    }
                }
            );

        return $count;
    }

    public function snapJsUrl(): string
    {
        return config('midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private function expireLocally(
        Reservation $reservation,
        ?Payment $payment
    ): Reservation {
        return DB::transaction(function () use (
            $reservation,
            $payment
        ): Reservation {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->id);

            if ($payment) {
                $payment = Payment::query()
                    ->lockForUpdate()
                    ->findOrFail($payment->id);
            }

            $expiresAt = $payment?->expires_at
                ?? $reservation->payment_expires_at;

            $deadlinePassed = $expiresAt !== null
                && $expiresAt->lessThanOrEqualTo(now());

            if (! $deadlinePassed) {
                return $reservation;
            }

            if ($payment?->isPending()) {
                $payment->markAsExpired();
            }

            if (
                $reservation->isPendingPayment()
                && (
                    $payment === null
                    || (
                        ! $payment->isSettlement()
                        && ! $payment->isPaid()
                    )
                )
            ) {
                $reservation->update([
                    'status' => Reservation::STATUS_EXPIRED,
                ]);
            }

            return $reservation->fresh([
                'payments',
            ]);
        });
    }

    private function configure(): void
    {
        if (blank(config('midtrans.server_key'))) {
            throw new RuntimeException(
                'MIDTRANS_SERVER_KEY belum diisi.'
            );
        }

        Config::$serverKey =
            (string) config(
                'midtrans.server_key'
            );

        Config::$isProduction =
            (bool) config(
                'midtrans.is_production'
            );

        Config::$isSanitized =
            (bool) config(
                'midtrans.is_sanitized'
            );

        Config::$is3ds =
            (bool) config(
                'midtrans.is_3ds'
            );
    }
}
