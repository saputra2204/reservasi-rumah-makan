<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Mengecek meja yang tersedia pada tanggal dan jam tertentu (termasuk bentrok jadwal).
 */
class PengecekKetersediaanMeja
{
    /**
     * Estimasi lama makan. Dipakai sebagai jarak aman antar jadwal
     * dan sebagai batas jeda Walk-In sebelum reservasi berikutnya.
     */
    public const RESERVATION_DURATION_MINUTES = 90;

    /**
     * Batas aman meja dianggap masih dipakai jika Kasir lupa menekan
     * "Meja Tersedia". Setelah batas ini meja bebas otomatis.
     */
    public const MAX_OCCUPANCY_MINUTES = 120;

    public function check(
        array $tableIds,
        string $date,
        string $time,
        bool $ignoreWalkIn = false
    ): Collection {
        $ids = collect($tableIds)
            ->map(fn($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            throw new InvalidArgumentException(
                'Pilih minimal satu meja.'
            );
        }

        $slot = $this->makeSlot($date, $time);

        $tables = RestaurantTable::query()
            ->whereIn('id', $ids)
            ->lockForUpdate()
            ->get();

        if ($tables->count() !== $ids->count()) {
            throw new InvalidArgumentException(
                'Terdapat meja yang tidak valid.'
            );
        }

        $inactive = $tables->filter(
            fn(RestaurantTable $table) =>
            ! $table->isAvailable()
        );

        if ($inactive->isNotEmpty()) {
            $names = $inactive
                ->map(
                    fn(RestaurantTable $table) =>
                    $table->displayName()
                )
                ->implode(', ');

            throw new InvalidArgumentException(
                "Meja tidak dapat digunakan: {$names}."
            );
        }

        $conflicts = $this->conflictingTableIds(
            $ids->all(),
            $slot['date'],
            $slot['start'],
            $slot['end'],
            $ignoreWalkIn
        );

        if ($conflicts->isNotEmpty()) {
            $names = $tables
                ->whereIn('id', $conflicts)
                ->map(
                    fn(RestaurantTable $table) =>
                    $table->displayName()
                )
                ->implode(', ');

            throw new InvalidArgumentException(
                "Meja sudah dipesan pada jam tersebut: {$names}."
            );
        }

        return $tables
            ->sortBy('table_number')
            ->values();
    }

    public function availableTablesForSlot(
        ?string $date,
        ?string $time,
        bool $ignoreWalkIn = false
    ): Collection {
        if (blank($date) || blank($time)) {
            return collect();
        }

        $tables = RestaurantTable::query()
            ->available()
            ->orderBy('table_number')
            ->get();

        try {
            $slot = $this->makeSlot($date, $time);
        } catch (Throwable) {
            return collect();
        }

        $conflicts = $this->conflictingTableIds(
            $tables->pluck('id')->all(),
            $slot['date'],
            $slot['start'],
            $slot['end'],
            $ignoreWalkIn
        );

        return $tables
            ->reject(
                fn(RestaurantTable $table) =>
                $conflicts->contains($table->id)
            )
            ->values();
    }

    private function makeSlot(
        string $date,
        string $time
    ): array {
        try {
            $start = Carbon::createFromFormat(
                'Y-m-d H:i',

                Carbon::parse($date)->toDateString()
                    . ' '
                    . substr($time, 0, 5)
            );
        } catch (Throwable) {
            throw new InvalidArgumentException(
                'Tanggal atau jam reservasi tidak valid.'
            );
        }

        return [
            'date' => $start->toDateString(),
            'start' => $start,
            'end' => $start
                ->copy()
                ->addMinutes(
                    self::RESERVATION_DURATION_MINUTES
                ),
        ];
    }

    private function conflictingTableIds(
        array $tableIds,
        string $date,
        Carbon $newStart,
        Carbon $newEnd,
        bool $ignoreWalkIn = false
    ): Collection {
        return Reservation::query()
            ->blocking()
            ->when(
                $ignoreWalkIn,
                fn($query) => $query->where(
                    fn($inner) => $inner
                        ->whereNull('order_type')
                        ->orWhere(
                            'order_type',
                            '!=',
                            Reservation::ORDER_TYPE_WALK_IN
                        )
                )
            )
            ->whereDate('reservation_date', $date)

            ->whereHas(
                'restaurantTables',
                fn($query) =>
                $query
                    ->whereIn('restaurant_tables.id', $tableIds)
                    ->whereNull('reservation_tables.released_at')
            )

            ->with([
                'restaurantTables' =>
                fn($query) =>
                $query
                    ->whereIn('restaurant_tables.id', $tableIds)
                    ->whereNull('reservation_tables.released_at'),
            ])

            ->get()

            ->filter(function (
                Reservation $reservation
            ) use (
                $date,
                $newStart,
                $newEnd
            ): bool {
                $start = $this->reservationStart(
                    $reservation,
                    $date
                );

                $end = $this->occupiedUntil($start);

                return $start->lt($newEnd)
                    && $end->gt($newStart);
            })

            ->flatMap(
                fn(Reservation $reservation) =>
                $reservation
                    ->restaurantTables
                    ->pluck('id')
            )

            ->unique()
            ->values();
    }

    /**
     * Meja dianggap terpakai sampai kapan.
     *
     * Selama masih dalam estimasi (90 menit), meja terpakai sampai
     * akhir estimasi. Jika transaksi sudah melewati estimasi dan Kasir
     * belum membebaskan meja, meja tetap dianggap terpakai sampai batas
     * aman (180 menit), sehingga pelanggan yang makan lebih lama tidak
     * kehilangan mejanya.
     */
    private function occupiedUntil(Carbon $start): Carbon
    {
        $end = $start
            ->copy()
            ->addMinutes(self::RESERVATION_DURATION_MINUTES);

        if ($end->lte(now())) {
            $hold = $start
                ->copy()
                ->addMinutes(self::MAX_OCCUPANCY_MINUTES);

            if ($hold->gt($end)) {
                $end = $hold;
            }
        }

        return $end;
    }

    private function reservationStart(
        Reservation $reservation,
        string $date
    ): Carbon {
        return Carbon::createFromFormat(
            'Y-m-d H:i',
            $date
                . ' '
                . substr(
                    (string) $reservation->reservation_time,
                    0,
                    5
                )
        );
    }

    /**
     * Status meja saat ini untuk tampilan Kasir.
     *
     * occupied = ada transaksi yang sudah mulai dan belum dibebaskan.
     * upcoming = belum dipakai, tetapi ada reservasi dimulai dalam
     *            waktu dekat (Walk-In tidak boleh memakai meja ini).
     *
     * @return Collection<int, array{state: string, time: string, overtime: bool}>
     */
    public function currentOccupancy(Collection $tables): Collection
    {
        $now = now();
        $today = $now->toDateString();
        $ids = $tables->pluck('id')->all();

        if (empty($ids)) {
            return collect();
        }

        $reservations = Reservation::query()
            ->blocking()
            ->whereDate('reservation_date', $today)
            ->whereHas(
                'restaurantTables',
                fn($query) =>
                $query
                    ->whereIn('restaurant_tables.id', $ids)
                    ->whereNull('reservation_tables.released_at')
            )
            ->with([
                'restaurantTables' =>
                fn($query) =>
                $query
                    ->whereIn('restaurant_tables.id', $ids)
                    ->whereNull('reservation_tables.released_at'),
            ])
            ->get();

        $result = collect();

        foreach ($reservations as $reservation) {
            $start = $this->reservationStart($reservation, $today);
            $end = $this->occupiedUntil($start);

            if ($start->lte($now) && $end->gt($now)) {
                $state = 'occupied';
            } elseif (
                $start->gt($now)
                && $start->lt(
                    $now->copy()->addMinutes(
                        self::RESERVATION_DURATION_MINUTES
                    )
                )
            ) {
                $state = 'upcoming';
            } else {
                continue;
            }

            foreach ($reservation->restaurantTables as $table) {
                if (($result[$table->id]['state'] ?? null) === 'occupied') {
                    continue;
                }

                $result[$table->id] = [
                    'state' => $state,
                    'time' => $start->format('H:i'),
                    'overtime' => $state === 'occupied'
                        && $now->gt(
                            $start->copy()->addMinutes(
                                self::RESERVATION_DURATION_MINUTES
                            )
                        ),
                ];
            }
        }

        return $result;
    }

    /**
     * Peringatan untuk dashboard Kasir.
     *
     * - konflik: ada reservasi yang akan dimulai dalam $leadMinutes menit
     *   (atau sudah dimulai), tetapi meja masih dipakai transaksi sebelumnya.
     * - melebihi: meja dipakai lebih lama dari estimasi.
     *
     * @return Collection<int, array{type: string, table: string, message: string}>
     */
    public function tableAlerts(int $leadMinutes = 30): Collection
    {
        $now = now();
        $today = $now->toDateString();

        $reservations = Reservation::query()
            ->blocking()
            ->whereDate('reservation_date', $today)
            ->whereHas(
                'restaurantTables',
                fn($query) =>
                $query->whereNull('reservation_tables.released_at')
            )
            ->with([
                'restaurantTables' =>
                fn($query) =>
                $query->whereNull('reservation_tables.released_at'),
            ])
            ->get();

        $byTable = [];

        foreach ($reservations as $reservation) {
            $start = $this->reservationStart($reservation, $today);

            foreach ($reservation->restaurantTables as $table) {
                $byTable[$table->id]['table'] = $table;
                $byTable[$table->id]['items'][] = [
                    'reservation' => $reservation,
                    'start' => $start,
                    'end' => $this->occupiedUntil($start),
                ];
            }
        }

        $alerts = collect();

        foreach ($byTable as $entry) {
            $items = collect($entry['items'])->sortBy(
                fn($item) => $item['start']->timestamp
            )->values();

            $current = $items->first(
                fn($item) =>
                $item['start']->lte($now) && $item['end']->gt($now)
            );

            if (! $current) {
                continue;
            }

            $next = $items->first(
                fn($item) =>
                $item['reservation']->id !== $current['reservation']->id
                    && $item['reservation']->order_type
                        !== Reservation::ORDER_TYPE_WALK_IN
                    && $item['start']->lt(
                        $now->copy()->addMinutes($leadMinutes)
                    )
                    && $item['end']->gt($now)
            );

            $name = $entry['table']->displayName();

            if ($next) {
                $alerts->push([
                    'type' => 'konflik',
                    'table' => $name,
                    'message' => $name
                        . ' masih dipakai sejak '
                        . $current['start']->format('H:i')
                        . ', padahal reservasi '
                        . $next['reservation']->reservation_code
                        . ' ('
                        . $next['reservation']->customer_name
                        . ') jam '
                        . $next['start']->format('H:i')
                        . '. Minta tamu menyelesaikan, atau siapkan meja lain.',
                ]);

                continue;
            }

            $limit = $current['start']->copy()->addMinutes(
                self::RESERVATION_DURATION_MINUTES
            );

            if ($now->gt($limit)) {
                $alerts->push([
                    'type' => 'melebihi',
                    'table' => $name,
                    'message' => $name
                        . ' dipakai sejak '
                        . $current['start']->format('H:i')
                        . ' ('
                        . $current['start']->diffInMinutes($now)
                        . ' menit), melebihi estimasi '
                        . self::RESERVATION_DURATION_MINUTES
                        . ' menit. Jika tamu sudah pergi, tekan Meja Tersedia.',
                ]);
            }
        }

        return $alerts->values();
    }

    /**
     * Kasir menandai meja sudah kosong. Hanya transaksi yang sudah
     * dimulai yang dibebaskan, reservasi yang belum dimulai tidak disentuh.
     */
    public function release(RestaurantTable $table): bool
    {
        $now = now();
        $today = $now->toDateString();

        return DB::transaction(function () use ($table, $now, $today): bool {
            $reservations = Reservation::query()
                ->blocking()
                ->whereDate('reservation_date', $today)
                ->whereHas(
                    'restaurantTables',
                    fn($query) =>
                    $query
                        ->where('restaurant_tables.id', $table->id)
                        ->whereNull('reservation_tables.released_at')
                )
                ->get();

            $released = false;

            foreach ($reservations as $reservation) {
                $start = $this->reservationStart($reservation, $today);

                if ($start->gt($now)) {
                    continue;
                }

                DB::table('reservation_tables')
                    ->where('reservation_id', $reservation->id)
                    ->where('restaurant_table_id', $table->id)
                    ->whereNull('released_at')
                    ->update([
                        'released_at' => $now,
                        'updated_at' => $now,
                    ]);

                $released = true;
            }

            return $released;
        });
    }
}
