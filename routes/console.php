<?php

use App\Services\MidtransService;
use App\Services\MidtransRefundService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(
        Inspiring::quote()
    );
})->purpose('Display an inspiring quote');

Schedule::call(
    fn() =>
    app(MidtransService::class)
        ->expireOverdue()
)
    ->name('expire-midtrans-payments')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::call(
    fn() => app(MidtransService::class)
        ->cancelPendingForCancelledReservations()
)
    ->name('cancel-midtrans-for-cancelled-reservations')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::call(
    fn() => app(MidtransRefundService::class)
        ->processOutstanding()
)
    ->name('process-midtrans-refunds')
    ->everyMinute()
    ->withoutOverlapping();
