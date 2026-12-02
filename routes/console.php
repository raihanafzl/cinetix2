<?php

use App\Services\BookingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:expire', function (BookingService $bookings) {
    $count = DB::transaction(fn () => $bookings->releaseExpired());

    $this->info("{$count} pemesanan kedaluwarsa dilepas.");
})->purpose('Tandai booking pending yang lewat batas waktu sebagai expired dan bebaskan kursinya');

Schedule::command('bookings:expire')->everyMinute()->withoutOverlapping();
