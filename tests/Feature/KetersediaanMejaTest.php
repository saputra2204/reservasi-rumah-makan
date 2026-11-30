<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\PengecekKetersediaanMeja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class KetersediaanMejaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 11, 30, 20, 0, 0));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_table_stays_occupied_after_90_minutes_until_cashier_releases_it(): void
    {
        $table = $this->table();

        // Pelanggan mulai 18:00, sekarang 20:00 (sudah 120 menit), belum dibebaskan.
        $this->reservation($table, '18:00');

        $available = app(PengecekKetersediaanMeja::class)
            ->availableTablesForSlot('2026-11-30', '20:00');

        $this->assertFalse($available->contains('id', $table->id));
    }

    public function test_table_is_free_after_cashier_releases_it(): void
    {
        $table = $this->table();
        $this->reservation($table, '18:00');

        $checker = app(PengecekKetersediaanMeja::class);

        $this->assertTrue($checker->release($table));

        $available = $checker->availableTablesForSlot('2026-11-30', '20:00');

        $this->assertTrue($available->contains('id', $table->id));
    }

    public function test_table_is_free_automatically_after_safety_limit(): void
    {
        $table = $this->table();

        // Mulai 16:30, sekarang 20:00 (210 menit), melewati batas aman 180 menit.
        $this->reservation($table, '16:30');

        $available = app(PengecekKetersediaanMeja::class)
            ->availableTablesForSlot('2026-11-30', '20:00');

        $this->assertTrue($available->contains('id', $table->id));
    }

    public function test_walk_in_cannot_take_table_with_reservation_starting_soon(): void
    {
        $table = $this->table();
        $this->reservation($table, '20:45');

        $this->expectException(InvalidArgumentException::class);

        app(PengecekKetersediaanMeja::class)
            ->check([$table->id], '2026-11-30', '20:00');
    }

    public function test_release_does_not_touch_reservation_that_has_not_started(): void
    {
        $table = $this->table();
        $this->reservation($table, '20:45');

        $this->assertFalse(
            app(PengecekKetersediaanMeja::class)->release($table)
        );

        $this->assertDatabaseHas('reservation_tables', [
            'restaurant_table_id' => $table->id,
            'released_at' => null,
        ]);
    }

    public function test_current_occupancy_reports_occupied_upcoming_and_overtime(): void
    {
        $occupied = $this->table(1);
        $upcoming = $this->table(2);

        $this->reservation($occupied, '18:00', 'MYCI-20261130-0001');
        $this->reservation($upcoming, '20:45', 'MYCI-20261130-0002');

        $info = app(PengecekKetersediaanMeja::class)
            ->currentOccupancy(RestaurantTable::all());

        $this->assertSame('occupied', $info[$occupied->id]['state']);
        $this->assertTrue($info[$occupied->id]['overtime']);
        $this->assertSame('upcoming', $info[$upcoming->id]['state']);
        $this->assertSame('20:45', $info[$upcoming->id]['time']);
    }

    private function table(int $number = 1): RestaurantTable
    {
        return RestaurantTable::create([
            'table_number' => $number,
            'capacity' => 4,
            'status' => RestaurantTable::STATUS_AVAILABLE,
        ]);
    }

    private function reservation(
        RestaurantTable $table,
        string $time,
        string $code = 'MYCI-20261130-0001'
    ): Reservation {
        $reservation = Reservation::create([
            'reservation_code' => $code,
            'customer_name' => 'Pelanggan Uji',
            'customer_phone' => '081234567890',
            'reservation_date' => '2026-11-30',
            'reservation_time' => $time,
            'status' => Reservation::STATUS_ACCEPTED,
            'initial_payment_type' => Reservation::PAYMENT_OPTION_DP,
            'subtotal_amount' => 100000,
            'dp_amount' => 30000,
            'dp_percentage_snapshot' => 30,
            'minimum_dp_amount_snapshot' => 25000,
            'payment_timeout_minutes_snapshot' => 30,
            'total_amount' => 100000,
            'paid_amount' => 30000,
            'remaining_amount' => 70000,
        ]);

        $reservation->restaurantTables()->attach($table->id);

        return $reservation;
    }
}
