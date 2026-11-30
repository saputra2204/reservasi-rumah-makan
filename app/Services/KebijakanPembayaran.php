<?php

namespace App\Services;

use App\Models\RestaurantSetting;
use InvalidArgumentException;

/**
 * Aturan pembayaran (DP atau lunas) dan perhitungan nominal DP dari pengaturan restoran.
 */
final readonly class KebijakanPembayaran
{
    public const DEFAULT_DP_PERCENTAGE = 30;

    public const DEFAULT_MINIMUM_DP_AMOUNT = 25000;

    public const DEFAULT_PAYMENT_TIMEOUT_MINUTES = 30;

    public const DEFAULT_CANCELLATION_CUTOFF_HOURS = 3;

    public function __construct(
        public int $dpPercentage,
        public float $minimumDpAmount,
        public int $paymentTimeoutMinutes,
        public int $cancellationCutoffHours,
    ) {
        if ($this->dpPercentage < 1 || $this->dpPercentage > 100) {
            throw new InvalidArgumentException('Persentase DP harus antara 1 sampai 100.');
        }

        if ($this->minimumDpAmount < 0) {
            throw new InvalidArgumentException('Minimum DP tidak boleh bernilai negatif.');
        }

        if ($this->paymentTimeoutMinutes < 1) {
            throw new InvalidArgumentException('Batas pembayaran minimal 1 menit.');
        }

        if ($this->cancellationCutoffHours < 0) {
            throw new InvalidArgumentException('Batas pembatalan tidak boleh bernilai negatif.');
        }
    }

    public static function fromRestaurantSetting(?RestaurantSetting $setting): self
    {
        return new self(
            dpPercentage: (int) ($setting?->dp_percentage ?? self::DEFAULT_DP_PERCENTAGE),
            minimumDpAmount: (float) ($setting?->minimum_dp_amount ?? self::DEFAULT_MINIMUM_DP_AMOUNT),
            paymentTimeoutMinutes: (int) ($setting?->payment_timeout_minutes ?? self::DEFAULT_PAYMENT_TIMEOUT_MINUTES),
            cancellationCutoffHours: (int) ($setting?->cancellation_cutoff_hours ?? self::DEFAULT_CANCELLATION_CUTOFF_HOURS),
        );
    }

    public function calculateDpAmount(float $totalAmount): float
    {
        if ($totalAmount <= 0) {
            return 0;
        }

        $percentageAmount = $totalAmount * ($this->dpPercentage / 100);

        return round(
            min(
                $totalAmount,
                max($this->minimumDpAmount, $percentageAmount)
            ),
            2
        );
    }

    /**
     * @return array{
     *     dp_percentage_snapshot:int,
     *     minimum_dp_amount_snapshot:float,
     *     payment_timeout_minutes_snapshot:int,
     *     cancellation_cutoff_hours_snapshot:int
     * }
     */
    public function reservationSnapshot(): array
    {
        return [
            'dp_percentage_snapshot' => $this->dpPercentage,
            'minimum_dp_amount_snapshot' => $this->minimumDpAmount,
            'payment_timeout_minutes_snapshot' => $this->paymentTimeoutMinutes,
            'cancellation_cutoff_hours_snapshot' => $this->cancellationCutoffHours,
        ];
    }
}
