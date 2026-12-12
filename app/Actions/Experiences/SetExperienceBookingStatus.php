<?php

declare(strict_types=1);

namespace App\Actions\Experiences;

use App\Domain\Booking\BookingException;
use App\Models\ExperienceBooking;
use App\Notifications\ExperienceBookingNotice;
use Illuminate\Support\Facades\DB;

final class SetExperienceBookingStatus
{
    private const ALLOWED = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function handle(ExperienceBooking $booking, string $to): ExperienceBooking
    {
        return DB::transaction(function () use ($booking, $to): ExperienceBooking {
            /** @var ExperienceBooking $b */
            $b = ExperienceBooking::query()->lockForUpdate()->findOrFail($booking->id);
            if (! in_array($to, self::ALLOWED[$b->status] ?? [], true)) {
                throw new BookingException('Changement de statut impossible ('.$b->statusLabel().' → '.(ExperienceBooking::STATUSES[$to] ?? $to).').');
            }
            $b->forceFill(['status' => $to])->save();
            if (in_array($to, ['confirmed', 'cancelled'], true)) {
                ExperienceBookingNotice::dispatchStatus($b);
            }
            $booking->setRawAttributes($b->getAttributes(), true);

            return $b;
        });
    }
}
