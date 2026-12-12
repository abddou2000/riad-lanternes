<?php

declare(strict_types=1);

namespace App\Actions\Rooms;

use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Models\RoomBlock;
use App\Models\RoomNight;
use App\Models\RoomUnit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Ferme une unité sur une période. Refusé si une nuit est déjà réservée ou bloquée.
 */
final class BlockRoomUnit
{
    public function handle(RoomUnit $unit, StayPeriod $period, ?string $reason = null, ?int $userId = null, ?int $feedId = null, ?string $externalUid = null): RoomBlock
    {
        try {
            return DB::transaction(function () use ($unit, $period, $reason, $userId, $feedId, $externalUid): RoomBlock {
                $block = RoomBlock::query()->create([
                    'room_unit_id' => $unit->id,
                    'starts_on' => $period->checkIn,
                    'ends_on' => $period->checkOut,
                    'reason' => $reason,
                    'created_by' => $userId,
                    'ical_feed_id' => $feedId,
                    'external_uid' => $externalUid,
                ]);
                RoomNight::query()->insert(array_map(fn (string $d) => [
                    'room_unit_id' => $unit->id, 'night' => $d, 'booking_room_id' => null,
                    'room_block_id' => $block->id, 'created_at' => now(),
                ], $period->nightDates()));

                return $block;
            });
        } catch (UniqueConstraintViolationException) {
            $taken = RoomNight::query()->where('room_unit_id', $unit->id)
                ->whereIn('night', $period->nightDates())->orderBy('night')->pluck('night')
                ->map(fn ($d) => $d->format('d/m'))->implode(', ');

            throw new BookingException("Impossible de bloquer : nuits déjà occupées ({$taken}).");
        }
    }
}
