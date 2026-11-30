<?php

namespace Tests\Unit;

use App\Models\Payment;
use App\Models\Reservation;
use PHPUnit\Framework\TestCase;

class TransisiStatusPembayaranTest extends TestCase
{
    public function test_paid_dp_confirms_the_reservation(): void
    {
        $payment = new Payment([
            'payment_type' => Payment::TYPE_DP,
        ]);

        $this->assertSame(
            Reservation::STATUS_ACCEPTED,
            $payment->reservationStatusAfterSuccess(70000)
        );
    }

    public function test_paid_full_payment_completes_the_reservation(): void
    {
        $payment = new Payment([
            'payment_type' => Payment::TYPE_FULL,
        ]);

        $this->assertSame(
            Reservation::STATUS_COMPLETED,
            $payment->reservationStatusAfterSuccess(0)
        );
    }

    public function test_paid_settlement_completes_a_zero_balance_reservation(): void
    {
        $payment = new Payment([
            'payment_type' => Payment::TYPE_SETTLEMENT,
        ]);

        $this->assertSame(
            Reservation::STATUS_COMPLETED,
            $payment->reservationStatusAfterSuccess(0)
        );
    }
}
