<?php

use App\Actions\Booking\ExpirePendingBookings;
use Illuminate\Support\Facades\Schedule;

// Demandes non confirmées à temps : expiration + libération des nuits (cron Hostinger : php artisan schedule:run chaque minute).
Schedule::call(fn () => app(ExpirePendingBookings::class)->handle())
    ->name('bookings:expire')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// Hébergement mutualisé (Hostinger) : pas de worker permanent, on vide la file chaque minute.
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping();

// Calendriers Airbnb / Booking.com : import toutes les 15 minutes.
Schedule::command('ical:sync')->everyFifteenMinutes()->withoutOverlapping();
