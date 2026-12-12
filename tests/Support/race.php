<?php

// Script lancé en parallèle par ConcurrencyTest : une tentative de réservation par processus.

use App\Actions\Booking\CreateBooking;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingRequest;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$_, $roomId, $in, $n] = $argv;
usleep(random_int(0, 2000));

try {
    $b = app(CreateBooking::class)->handle(new BookingRequest(
        period: StayPeriod::fromNights($in, 3),
        adults: 2,
        children: 0,
        roomIds: [(int) $roomId],
        guest: ['first_name' => 'Client', 'last_name' => (string) $n, 'email' => "c{$n}@example.com"],
    ));
    echo 'OK '.$b->reference;
} catch (BookingException $e) {
    echo 'REFUSED '.$e->getMessage();
}
