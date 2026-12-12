<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Domain\Booking\BookingException;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingRoom;
use App\Models\RoomNight;
use App\Notifications\BookingUpdated;
use Illuminate\Support\Facades\DB;

/**
 * Seul point d'entrée pour changer le statut d'une réservation.
 * Verrouille la ligne, vérifie la transition, libère les nuits si besoin, écrit l'historique.
 */
final class TransitionBooking
{
    public function handle(Booking $booking, BookingStatus $to, ?int $userId = null, ?string $comment = null): Booking
    {
        return DB::transaction(function () use ($booking, $to, $userId, $comment): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw BookingException::invalidTransition($from->label(), $to->label());
            }

            if ($from->holdsNights() && ! $to->holdsNights()) {
                RoomNight::query()
                    ->whereIn('booking_room_id', BookingRoom::query()->where('booking_id', $locked->id)->select('id'))
                    ->delete();
            }

            $locked->forceFill([
                'status' => $to,
                'expires_at' => $to === BookingStatus::Pending ? $locked->expires_at : null,
            ])->save();

            $locked->history()->create([
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $userId,
                'comment' => $comment,
            ]);

            $kind = match ($to) {
                BookingStatus::Confirmed => BookingUpdated::CONFIRMED,
                BookingStatus::Cancelled => BookingUpdated::CANCELLED,
                BookingStatus::Expired => BookingUpdated::EXPIRED,
                default => null,
            };
            if ($kind !== null) {
                BookingUpdated::dispatchFor($locked, $kind); // envoyé après le commit
            }

            $booking->setRawAttributes($locked->getAttributes(), true);

            return $locked;
        });
    }
}
