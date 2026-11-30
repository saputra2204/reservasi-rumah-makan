<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use InvalidArgumentException;

/**
 * Menentukan pilihan pembayaran awal (DP atau lunas) beserta nominalnya.
 */
final readonly class PilihanPembayaranAwal
{
    private function __construct(
        public string $option,
        public string $paymentType,
        public float $amount,
        public string $orderIdPrefix,
    ) {}

    public static function fromAmounts(
        string $option,
        float $dpAmount,
        float $totalAmount
    ): self {
        if (! in_array($option, Reservation::paymentOptions(), true)) {
            throw new InvalidArgumentException(
                'Pilih pembayaran DP atau lunas.'
            );
        }

        if ($totalAmount <= 0) {
            throw new InvalidArgumentException(
                'Total pembayaran harus lebih dari Rp 0.'
            );
        }

        if ($option === Reservation::PAYMENT_OPTION_DP) {
            if ($dpAmount <= 0 || $dpAmount > $totalAmount) {
                throw new InvalidArgumentException(
                    'Nominal DP reservasi tidak valid.'
                );
            }

            return new self(
                option: $option,
                paymentType: Payment::TYPE_DP,
                amount: $dpAmount,
                orderIdPrefix: 'MYCI-DP-',
            );
        }

        return new self(
            option: $option,
            paymentType: Payment::TYPE_FULL,
            amount: $totalAmount,
            orderIdPrefix: 'MYCI-FULL-',
        );
    }
}
