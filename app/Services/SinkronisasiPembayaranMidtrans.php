<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use RuntimeException;

/**
 * Dipakai layanan kedaluwarsa: memastikan Snap token, sinkron status, dan membatalkan transaksi Midtrans.
 */
class SinkronisasiPembayaranMidtrans
{
    public function __construct(
        private readonly PenangananStatusPembayaranMidtrans $statusHandler,
    ) {}

    public function ensureSnapToken(
        Reservation $reservation
    ): string {
        if (! $reservation->isPendingPayment()) {
            throw new InvalidArgumentException(
                'Reservasi ini tidak sedang menunggu pembayaran.'
            );
        }

        if ($reservation->paymentWindowHasExpired()) {
            throw new InvalidArgumentException(
                'Waktu pembayaran reservasi sudah habis.'
            );
        }

        $payment = $reservation
            ->midtransPayments()
            ->latest('id')
            ->first();

        if (! $payment) {
            throw new RuntimeException(
                'Data pembayaran Midtrans tidak ditemukan.'
            );
        }

        if (filled($payment->snap_token)) {
            return (string) $payment->snap_token;
        }

        $this->configure();

        $expiresAt = $reservation->payment_expires_at;

        if (! $expiresAt) {
            throw new RuntimeException(
                'Batas waktu pembayaran tidak ditemukan.'
            );
        }

        $startTime = $reservation
            ->created_at
            ->copy()
            ->timezone('Asia/Jakarta')
            ->format('Y-m-d H:i:s O');

        $durationMinutes = max(
            1,
            (int) round(
                $reservation
                    ->created_at
                    ->diffInMinutes($expiresAt)
            )
        );

        $params = [
            'transaction_details' => [
                'order_id' =>
                $payment->midtrans_order_id,

                'gross_amount' =>
                (int) round(
                    (float) $payment->amount
                ),
            ],

            'item_details' => [
                [
                    'id' =>
                    $reservation->reservation_code,

                    'price' =>
                    (int) round(
                        (float) $payment->amount
                    ),

                    'quantity' => 1,

                    'name' => Str::limit(
                        'Reservasi MYCI '
                            . $reservation->reservation_code,
                        50,
                        ''
                    ),
                ],
            ],

            'customer_details' => [
                'first_name' => Str::limit(
                    $reservation->customer_name,
                    50,
                    ''
                ),

                'phone' =>
                $reservation->customer_phone,
            ],

            'credit_card' => [
                'secure' =>
                (bool) config(
                    'midtrans.is_3ds',
                    true
                ),
            ],

            'expiry' => [
                'start_time' => $startTime,
                'unit' => 'minutes',
                'duration' => $durationMinutes,
            ],

            'page_expiry' => [
                'unit' => 'minutes',
                'duration' => $durationMinutes,
            ],

            'custom_field1' =>
            $reservation->reservation_code,
        ];

        $snapToken = Snap::getSnapToken($params);

        if (blank($snapToken)) {
            throw new RuntimeException(
                'Token pembayaran Midtrans tidak berhasil dibuat.'
            );
        }

        $payment->update([
            'snap_token' => $snapToken,
        ]);

        return $snapToken;
    }

    public function synchronize(
        Payment $payment
    ): Payment {
        if (blank($payment->midtrans_order_id)) {
            throw new InvalidArgumentException(
                'Order ID Midtrans tidak ditemukan.'
            );
        }

        $this->configure();

        $status = Transaction::status(
            $payment->midtrans_order_id
        );

        $payload = $this->toArray($status);

        return $this->statusHandler->handle(
            $payment,
            $payload
        );
    }

    public function synchronizeByOrderId(
        string $orderId
    ): Payment {
        $payment = Payment::query()
            ->where(
                'midtrans_order_id',
                $orderId
            )
            ->firstOrFail();

        return $this->synchronize($payment);
    }

    public function expireRemote(
        Payment $payment
    ): void {
        if (blank($payment->midtrans_order_id)) {
            return;
        }

        $this->configure();

        Transaction::expire(
            $payment->midtrans_order_id
        );
    }

    public function notificationSignatureIsValid(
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

        $signatureKey = (string) (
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
            || $signatureKey === ''
            || $serverKey === ''
        ) {
            return false;
        }

        $expectedSignature = hash(
            'sha512',

            $orderId
                . $statusCode
                . $grossAmount
                . $serverKey
        );

        return hash_equals(
            $expectedSignature,
            $signatureKey
        );
    }

    public function snapJsUrl(): string
    {
        return config('midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private function configure(): void
    {
        $serverKey = (string) config(
            'midtrans.server_key'
        );

        if ($serverKey === '') {
            throw new RuntimeException(
                'MIDTRANS_SERVER_KEY belum diatur.'
            );
        }

        Config::$serverKey = $serverKey;

        Config::$isProduction =
            (bool) config(
                'midtrans.is_production',
                false
            );

        Config::$isSanitized =
            (bool) config(
                'midtrans.is_sanitized',
                true
            );

        Config::$is3ds =
            (bool) config(
                'midtrans.is_3ds',
                true
            );
    }

    private function toArray(
        mixed $value
    ): array {
        return json_decode(
            json_encode(
                $value,
                JSON_THROW_ON_ERROR
            ),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }
}
