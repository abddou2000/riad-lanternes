<?php

declare(strict_types=1);

namespace App\Actions\Rooms;

use App\Domain\Booking\BookingException;
use App\Enums\UnitStatus;
use App\Models\RoomNight;
use App\Models\RoomUnit;

/**
 * Retirer une unité (diminuer le nombre de chambres).
 * - nuits à venir → refus ;
 * - historique passé → l'unité passe « retirée » (conservée pour l'historique) ;
 * - jamais utilisée → suppression réelle.
 */
final class DeleteRoomUnit
{
    public static function blockingReason(RoomUnit $unit): ?string
    {
        return $unit->hasFutureNights()
            ? "L'unité {$unit->code} a des nuits réservées ou bloquées à venir."
            : null;
    }

    public function handle(RoomUnit $unit): void
    {
        if ($reason = self::blockingReason($unit)) {
            throw new BookingException($reason);
        }
        if (RoomNight::query()->where('room_unit_id', $unit->id)->exists()) {
            $unit->update(['status' => UnitStatus::Retired]);

            return;
        }
        $unit->delete();
    }
}
