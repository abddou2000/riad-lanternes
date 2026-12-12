<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Domain\Booking\BookingException;
use App\Enums\BookingStatus;
use App\Models\Booking;

/**
 * Tâche planifiée : les demandes non confirmées à temps expirent et libèrent leurs nuits.
 */
final class ExpirePendingBookings
{
    public function __construct(private readonly TransitionBooking $transition) {}

    public function handle(): int
    {
        $count = 0;
        Booking::query()
            ->where('status', BookingStatus::Pending->value)
            ->where('expires_at', '<', now())
            ->orderBy('id')
            ->each(function (Booking $b) use (&$count): void {
                try {
                    $this->transition->handle($b, BookingStatus::Expired, null, 'Expiration automatique');
                    $count++;
                } catch (BookingException) {
                    // confirmée entre-temps par la réception : on ne touche à rien
                }
            });

        return $count;
    }
}
