<?php

namespace Tests\Support;

use App\Actions\Booking\CreateBooking;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingRequest;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;

trait BuildsBookings
{
    protected function book(Room $room, string $in, string $out, array $overrides = []): Booking
    {
        return app(CreateBooking::class)->handle(new BookingRequest(
            period: new StayPeriod($in, $out),
            adults: $overrides['adults'] ?? 2,
            children: $overrides['children'] ?? 0,
            roomIds: $overrides['roomIds'] ?? [$room->id],
            guest: ['first_name' => 'Claire', 'last_name' => 'Martin', 'email' => 'claire@example.com'],
            extras: $overrides['extras'] ?? [],
            source: $overrides['source'] ?? BookingSource::Website,
            initialStatus: $overrides['status'] ?? BookingStatus::Pending,
            idempotencyKey: $overrides['key'] ?? null,
        ));
    }

    protected function future(int $days): string
    {
        return today()->addDays($days)->toDateString();
    }
}
