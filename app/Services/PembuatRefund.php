<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Membuat data refund dari pembayaran yang dibatalkan.
 */
class PembuatRefund
{
    private const AUTOMATIC_MIDTRANS_METHODS = [
        'credit_card',
        'gopay',
        'shopeepay',
        'dana',
        'ovo',
        'qris',
        'kredivo',
        'akulaku',
    ];

    public function create(
        Reservation $reservation,
        Payment $payment,
        ?User $requestedBy
    ): PaymentRefund {
        if ($payment->reservation_id !== $reservation->id) {
            throw new InvalidArgumentException(
                'Pembayaran tidak berasal dari reservasi ini.'
            );
        }

        if (! $payment->isPaid() || $payment->isRefund()) {
            throw new InvalidArgumentException(
                'Hanya pembayaran berhasil yang dapat dikembalikan.'
            );
        }

        return PaymentRefund::query()->firstOrCreate(
            [
                'payment_id' => $payment->id,
            ],
            [
                'reservation_id' => $reservation->id,
                'requested_by' => $requestedBy?->id,
                'channel' => $this->channelFor($payment),
                'status' => PaymentRefund::STATUS_PENDING,
                'refund_key' => sprintf(
                    'MYCI-REF-%s-%d',
                    $reservation->reservation_code,
                    $payment->id
                ),
                'amount' => $payment->amount,
                'reason' => Str::limit(
                    $reservation->cancellation_reason
                        ?: 'Pembatalan reservasi pelanggan',
                    255,
                    ''
                ),
                'requested_at' => now(),
            ]
        );
    }

    private function channelFor(Payment $payment): string
    {
        $method = strtolower((string) $payment->payment_method);

        if (
            $payment->isMidtrans()
            && in_array(
                $method,
                self::AUTOMATIC_MIDTRANS_METHODS,
                true
            )
        ) {
            return PaymentRefund::CHANNEL_MIDTRANS;
        }

        return PaymentRefund::CHANNEL_MANUAL;
    }
}
