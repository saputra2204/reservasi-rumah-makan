<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Services\ReservationMidtransSettlementCreator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ReservationMidtransSettlementCreatorTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_creates_a_settlement_from_the_remaining_amount(): void
    {
        Carbon::setTestNow('2026-07-13 10:00:00');

        $payment = $this->creator()->create(
            $this->acceptedReservation()
        );

        $this->assertSame(
            Payment::TYPE_SETTLEMENT,
            $payment->payment_type
        );
        $this->assertSame(
            Payment::PROVIDER_MIDTRANS,
            $payment->payment_provider
        );
        $this->assertSame(70000.0, (float) $payment->amount);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertTrue(
            $payment->expires_at->equalTo(
                now()->addMinutes(30)
            )
        );
    }

    public function test_it_reuses_an_active_attempt_instead_of_duplicating_it(): void
    {
        Carbon::setTestNow('2026-07-13 10:00:00');

        $reservation = $this->acceptedReservation();
        $creator = $this->creator();

        $first = $creator->create($reservation);
        $second = $creator->create($reservation);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, $reservation->payments()->count());
    }

    public function test_it_allows_retry_after_the_previous_attempt_expires(): void
    {
        Carbon::setTestNow('2026-07-13 10:00:00');

        $reservation = $this->acceptedReservation();
        $creator = $this->creator();
        $first = $creator->create($reservation);

        Carbon::setTestNow('2026-07-13 10:31:00');

        $second = $creator->create($reservation);

        $this->assertFalse($first->is($second));
        $this->assertTrue($first->fresh()->isExpired());
        $this->assertSame(2, $reservation->payments()->count());
        $this->assertTrue($reservation->fresh()->isAccepted());
    }

    public function test_it_rejects_a_completed_reservation(): void
    {
        $reservation = $this->acceptedReservation();
        $reservation->update([
            'status' => Reservation::STATUS_COMPLETED,
            'remaining_amount' => 0,
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->creator()->create($reservation);
    }

    private function creator(): ReservationMidtransSettlementCreator
    {
        return app(ReservationMidtransSettlementCreator::class);
    }

    private function acceptedReservation(): Reservation
    {
        return Reservation::create([
            'reservation_code' => 'MYCI-20260713-0001',
            'customer_name' => 'Pelanggan Uji',
            'customer_phone' => '081234567890',
            'reservation_date' => '2026-07-14',
            'reservation_time' => '18:00',
            'status' => Reservation::STATUS_ACCEPTED,
            'initial_payment_type' =>
                Reservation::PAYMENT_OPTION_DP,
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
