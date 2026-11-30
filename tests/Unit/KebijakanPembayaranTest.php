<?php

namespace Tests\Unit;

use App\Services\KebijakanPembayaran;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class KebijakanPembayaranTest extends TestCase
{
    public function test_it_calculates_thirty_percent_dp(): void
    {
        $policy = $this->policy();

        $this->assertSame(60000.0, $policy->calculateDpAmount(200000));
    }

    public function test_it_applies_the_minimum_dp(): void
    {
        $policy = $this->policy();

        $this->assertSame(25000.0, $policy->calculateDpAmount(50000));
    }

    public function test_it_caps_dp_at_the_total_amount(): void
    {
        $policy = $this->policy();

        $this->assertSame(20000.0, $policy->calculateDpAmount(20000));
    }

    public function test_it_returns_zero_when_total_is_zero(): void
    {
        $policy = $this->policy();

        $this->assertSame(0.0, $policy->calculateDpAmount(0));
    }

    public function test_it_exposes_an_immutable_reservation_snapshot(): void
    {
        $policy = $this->policy();

        $this->assertSame([
            'dp_percentage_snapshot' => 30,
            'minimum_dp_amount_snapshot' => 25000.0,
            'payment_timeout_minutes_snapshot' => 30,
            'cancellation_cutoff_hours_snapshot' => 3,
        ], $policy->reservationSnapshot());
    }

    public function test_it_uses_approved_defaults_when_settings_are_unavailable(): void
    {
        $policy = KebijakanPembayaran::fromRestaurantSetting(null);

        $this->assertSame(30, $policy->dpPercentage);
        $this->assertSame(25000.0, $policy->minimumDpAmount);
        $this->assertSame(30, $policy->paymentTimeoutMinutes);
        $this->assertSame(3, $policy->cancellationCutoffHours);
    }

    public function test_it_rejects_an_invalid_dp_percentage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new KebijakanPembayaran(
            dpPercentage: 0,
            minimumDpAmount: 25000,
            paymentTimeoutMinutes: 30,
            cancellationCutoffHours: 3,
        );
    }

    private function policy(): KebijakanPembayaran
    {
        return new KebijakanPembayaran(
            dpPercentage: 30,
            minimumDpAmount: 25000,
            paymentTimeoutMinutes: 30,
            cancellationCutoffHours: 3,
        );
    }
}
