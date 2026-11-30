<?php

use App\Services\PembayaranMidtrans;
use App\Services\RefundMidtrans;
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
    app(PembayaranMidtrans::class)
        ->expireOverdue()
)
    ->name('expire-midtrans-payments')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::call(
    fn() => app(PembayaranMidtrans::class)
        ->cancelPendingForCancelledReservations()
)
    ->name('cancel-midtrans-for-cancelled-reservations')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::call(
    fn() => app(RefundMidtrans::class)
        ->processOutstanding()
)
    ->name('process-midtrans-refunds')
    ->everyMinute()
    ->withoutOverlapping();
