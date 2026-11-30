<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Services\PenangananStatusPembayaranMidtrans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusPelunasanMidtransTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_settlement_completes_the_reservation(): void
    {
        $reservation = $this->acceptedReservation();
        $payment = $this->settlementPayment($reservation);

        app(PenangananStatusPembayaranMidtrans::class)->handle(
            $payment,
            [
                'transaction_status' => 'settlement',
                'transaction_id' => 'midtrans-transaction-1',
                'payment_type' => 'bank_transfer',
                'gross_amount' => '70000.00',
            ]
        );

        $reservation->refresh();

        $this->assertTrue($payment->fresh()->isPaid());
        $this->assertTrue($reservation->isCompleted());
        $this->assertSame(100000.0, (float) $reservation->paid_amount);
        $this->assertSame(0.0, (float) $reservation->remaining_amount);
    }

    public function test_expired_settlement_keeps_the_reservation_accepted(): void
    {
        $reservation = $this->acceptedReservation();
        $payment = $this->settlementPayment($reservation);

        app(PenangananStatusPembayaranMidtrans::class)->handle(
            $payment,
            [
                'transaction_status' => 'expire',
            ]
        );

        $reservation->refresh();

        $this->assertTrue($payment->fresh()->isExpired());
        $this->assertTrue($reservation->isAccepted());
        $this->assertSame(70000.0, (float) $reservation->remaining_amount);
    }

    private function settlementPayment(Reservation $reservation): Payment
    {
        return $reservation->payments()->create([
            'payment_type' => Payment::TYPE_SETTLEMENT,
            'payment_provider' => Payment::PROVIDER_MIDTRANS,
            'midtrans_order_id' => 'MYCI-SETTLE-TEST-01',
            'amount' => 70000,
            'status' => Payment::STATUS_PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    private function acceptedReservation(): Reservation
    {
        $reservation = Reservation::create([
            'reservation_code' => 'MYCI-20260713-0001',
            'customer_name' => 'Pelanggan Uji',
            'customer_phone' => '081234567890',
            'reservation_date' => '2026-07-14',
            'reservation_time' => '18:00',
            'status' => Reservation::STATUS_ACCEPTED,
            'initial_payment_type' => Reservation::PAYMENT_OPTION_DP,
            'subtotal_amount' => 100000,
            'dp_amount' => 30000,
            'dp_percentage_snapshot' => 30,
            'minimum_dp_amount_snapshot' => 25000,
            'payment_timeout_minutes_snapshot' => 30,
            'cancellation_cutoff_hours_snapshot' => 3,
            'promo_amount' => 0,
            'total_amount' => 100000,
            'paid_amount' => 30000,
            'remaining_amount' => 70000,
        ]);

        $reservation->payments()->create([
            'payment_type' => Payment::TYPE_DP,
            'payment_provider' => Payment::PROVIDER_MIDTRANS,
            'midtrans_order_id' => 'MYCI-DP-TEST-01',
            'amount' => 30000,
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
        ]);

        return $reservation;
    }
}
