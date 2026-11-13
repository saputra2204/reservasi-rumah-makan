<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Facades\URL;

final class PublicReservationUrlGenerator
{
    public function show(Reservation $reservation): string
    {
        return $this->signedRoute(
            'reservasi.show',
            $reservation
        );
    }

    public function paymentSync(Reservation $reservation): string
    {
        return $this->signedRoute(
            'reservasi.payment.sync',
            $reservation
        );
    }

    public function paymentStatus(Reservation $reservation): string
    {
        return $this->signedRoute(
            'reservasi.payment.status',
            $reservation
        );
    }

    public function settlementCreate(Reservation $reservation): string
    {
        return $this->signedRoute(
            'reservasi.payment.settlement',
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
