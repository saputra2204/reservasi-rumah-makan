<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Facades\URL;

/**
 * Membuat URL bertanda tangan untuk halaman reservasi publik.
 */
final class PembuatUrlReservasiPublik
{
    public function show(Reservation $reservation): string
    {
        return $this->signedRoute(
            'reservasi.detail',
            $reservation
        );
    }

    public function paymentSync(Reservation $reservation): string
    {
        return $this->signedRoute(
            'reservasi.pembayaran.sinkron',
            $reservation
        );
    }

    public function paymentStatus(Reservation $reservation): string
    {
        return $this->signedRoute(
            'reservasi.pembayaran.status',
            $reservation
        );
    }

    public function settlementCreate(Reservation $reservation): string
    {
        return $this->signedRoute(
            'reservasi.pembayaran.pelunasan',
            $reservation
        );
    }

    private function signedRoute(
        string $routeName,
        Reservation $reservation
    ): string
    {
        return URL::signedRoute(
            $routeName,
            [
                'reservation' =>
                    $reservation->reservation_code,
            ],
            absolute: false
        );
    }
}
