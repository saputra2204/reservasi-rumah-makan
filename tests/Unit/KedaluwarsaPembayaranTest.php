<?php

namespace Tests\Unit;

use App\Models\Payment;
use Carbon\Carbon;
use Tests\TestCase;

class KedaluwarsaPembayaranTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_a_pending_payment_past_its_deadline_is_expired(): void
    {
        Carbon::setTestNow('2026-07-13 10:00:00');

        $payment = new Payment([
            'status' => Payment::STATUS_PENDING,
            'expires_at' => now()->subSecond(),
        ]);

        $this->assertTrue(
            $payment->paymentWindowExpired()
        );
    }

    public function test_a_paid_payment_is_not_treated_as_expired(): void
    {
        Carbon::setTestNow('2026-07-13 10:00:00');

        $payment = new Payment([
            'status' => Payment::STATUS_PAID,
            'expires_at' => now()->subMinute(),
        ]);

        $this->assertFalse(
            $payment->paymentWindowExpired()
        );
    }
}
