<?php

namespace App\Services;

use App\Models\Reservation;
use Carbon\CarbonInterface;

/**
 * Membuat kode reservasi unik.
 */
class PembuatKodeReservasi
{
    public function generate(?CarbonInterface $date = null): string
    {
        $date ??= now();

        $prefix = 'MYCI-' . $date->format('Ymd') . '-';

        $latestCode = Reservation::query()
            ->where('reservation_code', 'like', $prefix . '%')
            ->orderByDesc('reservation_code')
            ->lockForUpdate()
            ->value('reservation_code');

        $nextNumber = 1;

        if ($latestCode) {
            $latestNumber = (int) substr($latestCode, -4);
            $nextNumber = $latestNumber + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
