<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationSettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ReservationSettlementServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_cannot_settle_while_midtrans_is_active(): void
    {
        $reservation = $this->reservation();

        $reservation->payments()->create([
            'payment_type' => Payment::TYPE_SETTLEMENT,
            'payment_provider' => Payment::PROVIDER_MIDTRANS,
            'midtrans_order_id' => 'MYCI-SETTLE-TEST-01',
            'amount' => 70000,
            'status' => Payment::STATUS_PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(ReservationSettlementService::class)->settle(
            $reservation,
            $this->cashier(),
            'cash'
        );
    }

    public function test_an_expired_reservation_cannot_be_settled(): void
    {
        $reservation = $this->reservation();
        $reservation->update([
            'status' => Reservation::STATUS_EXPIRED,
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(ReservationSettlementService::class)->settle(
            $reservation,
            $this->cashier(),
            'cash'
        );
    }

    private function cashier(): User
    {
        return User::create([
            'name' => 'Kasir Uji',
            'email' => 'kasir@example.test',
            'password' => 'password',
            'role' => User::ROLE_KASIR,
            'is_active' => true,
        ]);
    }

    private function reservation(): Reservation
    {
        return Reservation::create([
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
    }
}
