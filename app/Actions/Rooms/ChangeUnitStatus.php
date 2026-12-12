<?php

declare(strict_types=1);

namespace App\Actions\Rooms;

use App\Domain\Booking\BookingException;
use App\Enums\UnitStatus;
use App\Models\RoomUnit;

final class ChangeUnitStatus
{
    public function handle(RoomUnit $unit, UnitStatus $status): RoomUnit
    {
        if ($status !== UnitStatus::Active && $unit->nights()->whereNotNull('booking_room_id')->where('night', '>=', today()->toDateString())->exists()) {
            throw new BookingException("L'unité {$unit->code} a des réservations à venir : déplacez-les d'abord.");
        }
        $unit->update(['status' => $status]);

        return $unit;
    }
}
