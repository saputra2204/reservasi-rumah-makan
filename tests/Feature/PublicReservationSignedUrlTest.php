<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Services\PublicReservationUrlGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicReservationSignedUrlTest extends TestCase
{
    public function test_public_reservation_urls_have_valid_relative_signatures(): void
    {
        $reservation = $this->reservation();
        $generator = app(PublicReservationUrlGenerator::class);

        $urls = [
            $generator->show($reservation),
            $generator->paymentSync($reservation),
            $generator->paymentStatus($reservation),
            $generator->settlementCreate($reservation),
        ];

        foreach ($urls as $url) {
            $request = Request::create($url);

            $this->assertTrue(
                $request->hasValidRelativeSignature()
            );
        }
    }

    public function test_a_tampered_reservation_code_invalidates_the_signature(): void
    {
        $url = app(PublicReservationUrlGenerator::class)
            ->show($this->reservation());

        $tamperedUrl = str_replace(
            'MYCI-20260713-0001',
            'MYCI-20260713-0002',
            $url
        );

        $this->assertFalse(
            Request::create($tamperedUrl)
                ->hasValidRelativeSignature()
        );
    }

    public function test_sensitive_public_routes_require_relative_signatures(): void
    {
        foreach ([
            'reservasi.show',
            'reservasi.payment.sync',
            'reservasi.payment.status',
            'reservasi.payment.settlement',
        ] as $routeName) {
            $middleware = Route::getRoutes()
                ->getByName($routeName)
                ->gatherMiddleware();

            $this->assertContains(
                'signed:relative',
                $middleware
            );
        }
    }

    private function reservation(): Reservation
    {
        return new Reservation([
            'reservation_code' =>
                'MYCI-20260713-0001',
        ]);
    }
}
