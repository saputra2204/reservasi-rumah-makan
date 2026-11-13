<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\RestaurantTable;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Throwable;

class ReservationTableAvailabilityChecker
{
    public const RESERVATION_DURATION_MINUTES = 90;

    public function check(
        array $tableIds,
        string $date,
        string $time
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
            $slot['end']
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
        ?string $time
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
            $slot['end']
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
        Carbon $newEnd
    ): Collection {
        return Reservation::query()
            ->blocking()
            ->whereDate('reservation_date', $date)

            ->whereHas(
                'restaurantTables',
                fn($query) =>
                $query->whereIn(
                    'restaurant_tables.id',
                    $tableIds
                )
            )

            ->with([
                'restaurantTables' =>
                fn($query) =>
                $query->whereIn(
                    'restaurant_tables.id',
                    $tableIds
                ),
            ])

            ->get()

            ->filter(function (
                Reservation $reservation
            ) use (
                $date,
                $newStart,
                $newEnd
            ): bool {
                $start = Carbon::createFromFormat(
                    'Y-m-d H:i',

                    $date
                        . ' '
                        . substr(
                            (string) $reservation->reservation_time,
                            0,
                            5
                        )
                );

                $end = $start
                    ->copy()
                    ->addMinutes(
                        self::RESERVATION_DURATION_MINUTES
                    );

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
}
