<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\Reservation;
use App\Models\User;
use App\Services\MidtransRefundService;
use App\Services\ReservationCancellationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransRefundServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-07-14 14:00:00');
        config([
            'midtrans.server_key' => 'SB-Mid-server-test',
            'midtrans.is_production' => false,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_midtrans_refund_waits_for_bank_confirmation(): void
    {
        $refund = $this->automaticRefund();

        Http::fake([
            'api.sandbox.midtrans.com/v2/*' => Http::sequence()
                ->push([
                    'status_code' => '200',
                    'transaction_status' => 'refund',
                    'refund_chargeback_id' => 10,
                    'refund_key' => $refund->refund_key,
                    'refund_amount' => '90000.00',
                ], 200)
                ->push([
                    'status_code' => '200',
                    'transaction_status' => 'refund',
                    'refund_amount' => '90000.00',
                    'refunds' => [
                        [
                            'refund_key' => $refund->refund_key,
                            'refund_amount' => '90000.00',
                            'bank_confirmed_at' => '2026-07-14 14:05:00',
                        ],
                    ],
                ], 200),
        ]);

        $service = app(MidtransRefundService::class);
        $refund = $service->process($refund);

        $this->assertTrue($refund->isProcessing());
        $this->assertTrue($refund->payment->fresh()->isPaid());

        $refund = $service->synchronize($refund);

        $this->assertTrue($refund->isCompleted());
        $this->assertTrue($refund->payment->fresh()->isRefunded());
        $this->assertSame(
            0.0,
            (float) $refund->reservation->fresh()->paid_amount
        );
    }

    public function test_rejected_automatic_refund_falls_back_to_manual(): void
    {
        $refund = $this->automaticRefund();

        Http::fake([
            'api.sandbox.midtrans.com/v2/*' => Http::response([
                'status_code' => '412',
                'status_message' => 'Refund capability is not available',
            ], 200),
        ]);

        $refund = app(MidtransRefundService::class)->process($refund);

        $this->assertTrue($refund->isPending());
        $this->assertTrue($refund->isManual());
        $this->assertNotNull($refund->last_error);
    }

    private function automaticRefund(): PaymentRefund
    {
        $reservation = Reservation::create([
            'reservation_code' => 'MYCI-REFUND-AUTO-01',
            'customer_name' => 'Pelanggan Uji',
            'customer_phone' => '081234567890',
            'reservation_date' => '2026-07-14',
            'reservation_time' => '18:00',
            'status' => Reservation::STATUS_COMPLETED,
            'initial_payment_type' => Reservation::PAYMENT_OPTION_FULL,
            'subtotal_amount' => 90000,
            'dp_amount' => 27000,
            'dp_percentage_snapshot' => 30,
            'minimum_dp_amount_snapshot' => 25000,
            'payment_timeout_minutes_snapshot' => 30,
            'cancellation_cutoff_hours_snapshot' => 3,
            'promo_amount' => 0,
            'total_amount' => 90000,
            'paid_amount' => 90000,
            'remaining_amount' => 0,
        ]);

        $reservation->payments()->create([
            'payment_type' => Payment::TYPE_FULL,
            'payment_method' => 'qris',
            'payment_provider' => Payment::PROVIDER_MIDTRANS,
            'midtrans_order_id' => 'MYCI-FULL-REFUND-AUTO-01',
            'midtrans_transaction_id' => 'transaction-refund-auto-01',
            'amount' => 90000,
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
            'raw_response' => [
                'transaction_status' => 'settlement',
            ],
        ]);

        $cashier = User::create([
            'name' => 'Kasir Refund',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role' => User::ROLE_KASIR,
            'is_active' => true,
        ]);

        $reservation = app(ReservationCancellationService::class)->cancel(
            $reservation,
            $cashier,
            'Pelanggan berhalangan hadir',
            true
        );

        return $reservation->paymentRefunds()->firstOrFail();
    }
}
