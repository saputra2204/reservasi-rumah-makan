<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ManualRefundCompletionService;
use App\Services\MidtransPaymentStatusHandler;
use App\Services\ReservationCancellationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ReservationCancellationRefundTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_exactly_three_hours_before_is_allowed_and_refunds_all_paid_transactions(): void
    {
        Carbon::setTestNow('2026-07-14 15:00:00');

        $reservation = $this->completedReservation();
        $cashier = $this->cashier();
        $this->createPaidTransactions($reservation, $cashier);

        $reservation = $this->cancellationService()->cancel(
            $reservation,
            $cashier,
            'Pelanggan berhalangan hadir',
            true
        );

        $this->assertTrue($reservation->isCancelled());
        $this->assertNotNull($reservation->cancellation_wa_confirmed_at);
        $this->assertSame(0.0, (float) $reservation->remaining_amount);
        $this->assertSame(90000.0, (float) $reservation->paid_amount);
        $this->assertSame(2, $reservation->paymentRefunds()->count());
        $this->assertSame(
            90000.0,
            (float) $reservation->paymentRefunds()->sum('amount')
        );
        $this->assertDatabaseHas('payment_refunds', [
            'channel' => PaymentRefund::CHANNEL_MIDTRANS,
            'amount' => 30000,
        ]);
        $this->assertDatabaseHas('payment_refunds', [
            'channel' => PaymentRefund::CHANNEL_MANUAL,
            'amount' => 60000,
        ]);
        $this->assertFalse(
            Reservation::query()
                ->blocking()
                ->whereKey($reservation->id)
                ->exists()
        );
    }

    public function test_less_than_three_hours_before_is_rejected(): void
    {
        Carbon::setTestNow('2026-07-14 15:00:01');

        $reservation = $this->acceptedReservation();

        try {
            $this->cancellationService()->cancel(
                $reservation,
                $this->cashier(),
                'Terlambat membatalkan',
                true
            );

            $this->fail('Pembatalan seharusnya ditolak.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString(
                'Pembatalan ditutup',
                $exception->getMessage()
            );
        }

        $this->assertTrue($reservation->fresh()->isAccepted());
        $this->assertSame(0, $reservation->paymentRefunds()->count());
    }

    public function test_whatsapp_confirmation_is_required(): void
    {
        Carbon::setTestNow('2026-07-14 14:00:00');

        $this->expectException(InvalidArgumentException::class);

        $this->cancellationService()->cancel(
            $this->acceptedReservation(),
            $this->cashier(),
            'Belum dikonfirmasi',
            false
        );
    }

    public function test_manual_refund_completion_updates_the_financial_balance(): void
    {
        Carbon::setTestNow('2026-07-14 14:00:00');

        $reservation = $this->completedReservation();
        $cashier = $this->cashier();
        $this->createPaidTransactions($reservation, $cashier);

        $reservation = $this->cancellationService()->cancel(
            $reservation,
            $cashier,
            'Pelanggan berhalangan hadir',
            true
        );

        $manualRefund = $reservation->paymentRefunds()
            ->where('channel', PaymentRefund::CHANNEL_MANUAL)
            ->firstOrFail();

        app(ManualRefundCompletionService::class)->complete(
            $manualRefund,
            $cashier,
            true
        );

        $this->assertTrue($manualRefund->fresh()->isCompleted());
        $this->assertTrue($manualRefund->payment->fresh()->isRefunded());
        $this->assertSame(
            30000.0,
            (float) $reservation->fresh()->paid_amount
        );
    }

    public function test_late_midtrans_payment_does_not_reactivate_a_cancelled_reservation(): void
    {
        Carbon::setTestNow('2026-07-14 14:00:00');

        $reservation = $this->acceptedReservation();
        $cashier = $this->cashier();

        $reservation->payments()->create([
            'payment_type' => Payment::TYPE_DP,
            'payment_method' => 'qris',
            'payment_provider' => Payment::PROVIDER_MIDTRANS,
            'midtrans_order_id' => 'MYCI-DP-LATE-01',
            'amount' => 30000,
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $pendingSettlement = $reservation->payments()->create([
            'payment_type' => Payment::TYPE_SETTLEMENT,
            'payment_provider' => Payment::PROVIDER_MIDTRANS,
            'midtrans_order_id' => 'MYCI-SETTLE-LATE-01',
            'amount' => 60000,
            'status' => Payment::STATUS_PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);

        $reservation = $this->cancellationService()->cancel(
            $reservation,
            $cashier,
            'Pembatalan sebelum pembayaran selesai',
            true
        );

        app(MidtransPaymentStatusHandler::class)->handle(
            $pendingSettlement,
            [
                'transaction_status' => 'settlement',
                'transaction_id' => 'late-transaction-1',
                'payment_type' => 'qris',
                'gross_amount' => '60000.00',
            ]
        );

        $reservation->refresh();

        $this->assertTrue($reservation->isCancelled());
        $this->assertTrue($pendingSettlement->fresh()->isPaid());
        $this->assertSame(90000.0, (float) $reservation->paid_amount);
        $this->assertSame(2, $reservation->paymentRefunds()->count());
    }

    private function cancellationService(): ReservationCancellationService
    {
        return app(ReservationCancellationService::class);
    }

    private function createPaidTransactions(
        Reservation $reservation,
        User $cashier
    ): void {
        $reservation->payments()->create([
            'payment_type' => Payment::TYPE_DP,
            'payment_method' => 'qris',
            'payment_provider' => Payment::PROVIDER_MIDTRANS,
            'midtrans_order_id' => 'MYCI-DP-CANCEL-01',
            'amount' => 30000,
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $reservation->payments()->create([
            'payment_type' => Payment::TYPE_SETTLEMENT,
            'payment_method' => 'cash',
            'amount' => 60000,
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
            'processed_by' => $cashier->id,
        ]);
    }

    private function cashier(): User
    {
        return User::create([
            'name' => 'Kasir Refund',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => User::ROLE_KASIR,
            'is_active' => true,
        ]);
    }

    private function acceptedReservation(): Reservation
    {
        return $this->reservation(Reservation::STATUS_ACCEPTED, 30000, 70000);
    }

    private function completedReservation(): Reservation
    {
        return $this->reservation(Reservation::STATUS_COMPLETED, 90000, 0);
    }

    private function reservation(
        string $status,
        float $paidAmount,
        float $remainingAmount
    ): Reservation {
        return Reservation::create([
            'reservation_code' => 'MYCI-' . fake()->unique()->numerify('########'),
            'customer_name' => 'Pelanggan Uji',
            'customer_phone' => '081234567890',
            'reservation_date' => '2026-07-14',
            'reservation_time' => '18:00',
            'status' => $status,
            'initial_payment_type' => Reservation::PAYMENT_OPTION_DP,
            'subtotal_amount' => 100000,
            'dp_amount' => 30000,
            'dp_percentage_snapshot' => 30,
            'minimum_dp_amount_snapshot' => 25000,
            'payment_timeout_minutes_snapshot' => 30,
            'cancellation_cutoff_hours_snapshot' => 3,
            'promo_amount' => 10000,
            'total_amount' => 90000,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
        ]);
    }
}
