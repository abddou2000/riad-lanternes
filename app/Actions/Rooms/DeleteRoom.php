<?php

declare(strict_types=1);

namespace App\Actions\Rooms;

use App\Domain\Booking\BookingException;
use App\Models\Room;
use App\Models\RoomNight;

/**
 * Suppression (soft) d'une chambre : refusée si une de ses unités a des nuits à venir.
 */
final class DeleteRoom
{
    public static function blockingReason(Room $room): ?string
    {
        $future = RoomNight::query()
            ->whereIn('room_unit_id', $room->units()->select('id'))
            ->where('night', '>=', today()->toDateString())
            ->whereNotNull('booking_room_id')
            ->exists();

        return $future ? 'Cette chambre a des réservations à venir. Masquez-la plutôt que de la supprimer.' : null;
    }

    public function handle(Room $room): void
    {
        if ($reason = self::blockingReason($room)) {
            throw new BookingException($reason);
        }
        $room->forceFill(['is_published' => false])->save();
        $room->delete();
    }
}
