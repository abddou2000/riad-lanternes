<?php

// Sprint 16 — processus PHP indépendant (vraie connexion MariaDB) lancé en parallèle par les tests de concurrence.
// Usage : php worker.php <scenario> <args...>   → affiche « OK … » ou « REFUSED … »

use App\Actions\Billing\IssueInvoice;
use App\Actions\Booking\CreateBooking;
use App\Actions\Experiences\BookExperience;
use App\Actions\Payments\CompletePayment;
use App\Actions\Rooms\BlockRoomUnit;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingRequest;
use App\Domain\Payments\PaymentException;
use App\Models\Booking;
use App\Models\Experience;
use App\Models\RoomUnit;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['queue.default' => 'sync', 'mail.default' => 'array']);

$scenario = $argv[1];
$a = array_slice($argv, 2);
usleep(random_int(0, 3000));

try {
    $out = match ($scenario) {
        'book' => app(CreateBooking::class)->handle(new BookingRequest(
            period: StayPeriod::fromNights($a[1], (int) $a[2]), adults: 2, children: 0, roomIds: [(int) $a[0]],
            guest: ['first_name' => 'P', 'last_name' => 'W'.$a[3], 'email' => "w{$a[3]}@example.com"],
        ))->reference,
        'block' => 'block#'.app(BlockRoomUnit::class)->handle(RoomUnit::query()->findOrFail((int) $a[0]), StayPeriod::fromNights($a[1], (int) $a[2]), 'travaux')->id,
        'invoice' => app(IssueInvoice::class)->handle(Booking::query()->findOrFail((int) $a[0]))->number,
        'experience' => app(BookExperience::class)->handle(Experience::query()->findOrFail((int) $a[0]), CarbonImmutable::parse($a[1]), (int) $a[2],
            ['first_name' => 'X', 'last_name' => 'Y', 'email' => 'x@example.com', 'phone' => '+212600000000'], (string) Str::uuid())->reference,
        'payment' => app(CompletePayment::class)->handle($a[0], true, (int) $a[1], 'cmi:T'.$a[2], [])->status,
    };
    echo 'OK '.$out;
} catch (BookingException|PaymentException $e) {
    echo 'REFUSED '.$e->getMessage();
}
