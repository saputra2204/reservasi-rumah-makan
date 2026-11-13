<?php

namespace Tests\Unit;

use App\Models\Payment;
use App\Models\Reservation;
use App\Services\InitialPaymentSelection;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class InitialPaymentSelectionTest extends TestCase
{
    public function test_dp_selection_uses_the_calculated_dp_amount(): void
    {
        $selection = InitialPaymentSelection::fromAmounts(
            Reservation::PAYMENT_OPTION_DP,
            30000,
            100000
        );

        $this->assertSame(Payment::TYPE_DP, $selection->paymentType);
        $this->assertSame(30000.0, $selection->amount);
        $this->assertSame('MYCI-DP-', $selection->orderIdPrefix);
    }

    public function test_full_selection_uses_the_total_amount(): void
    {
        $selection = InitialPaymentSelection::fromAmounts(
            Reservation::PAYMENT_OPTION_FULL,
            30000,
            100000
        );

        $this->assertSame(Payment::TYPE_FULL, $selection->paymentType);
        $this->assertSame(100000.0, $selection->amount);
        $this->assertSame('MYCI-FULL-', $selection->orderIdPrefix);
    }

    public function test_no_payment_option_is_selected_implicitly(): void
    {
        $this->expectException(InvalidArgumentException::class);

        InitialPaymentSelection::fromAmounts('', 30000, 100000);
    }

    public function test_it_rejects_a_dp_above_the_total(): void
    {
        $this->expectException(InvalidArgumentException::class);

        InitialPaymentSelection::fromAmounts(
            Reservation::PAYMENT_OPTION_DP,
            110000,
            100000
        );
    }
}
