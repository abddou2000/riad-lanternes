<?php

use App\Actions\Booking\ExpirePendingBookings;
use Illuminate\Support\Facades\Schedule;

// Demandes non confirmées à temps : expiration + libération des nuits (cron Hostinger : php artisan schedule:run chaque minute).
Schedule::call(fn () => app(ExpirePendingBookings::class)->handle())
    ->name('bookings:expire')
    ->everyFiveMinutes()
    ->withoutOverlapping();
