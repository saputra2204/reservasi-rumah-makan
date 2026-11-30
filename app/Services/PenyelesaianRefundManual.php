<?php

namespace App\Services;

use App\Models\PaymentRefund;
use App\Models\User;
use InvalidArgumentException;

/**
 * Menyelesaikan refund yang dilakukan manual oleh kasir.
 */
class PenyelesaianRefundManual
{
    public function __construct(
        private readonly PenyelesaianRefund $finalizer
    ) {}

    public function complete(
        PaymentRefund $refund,
        User $cashier,
        bool $moneyReturned
    ): PaymentRefund {
        if (! $cashier->isActive() || ! $cashier->isKasir()) {
            throw new InvalidArgumentException(
                'Refund manual hanya boleh dikonfirmasi oleh Kasir aktif.'
            );
        }

        if (! $moneyReturned) {
            throw new InvalidArgumentException(
                'Konfirmasi pengembalian uang wajib dicentang.'
            );
        }

        return $this->finalizer->complete(
            refund: $refund,
            confirmedBy: $cashier,
            rawResponse: [
                'method' => 'manual',
                'confirmed_at' => now()->toIso8601String(),
            ],
            expectedChannel: PaymentRefund::CHANNEL_MANUAL
        );
    }
}
