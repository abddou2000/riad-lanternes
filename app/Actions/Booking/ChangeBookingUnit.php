<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Domain\Booking\BookingException;
use App\Enums\UnitStatus;
use App\Models\Booking;
use App\Models\BookingRoom;
use App\Models\RoomNight;
use App\Models\RoomUnit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Déplace une ligne de réservation vers une autre unité de la même chambre (même prix, mêmes dates).
 * Tout ou rien : si une seule nuit est prise sur l'unité cible, rien ne change.
 */
final class ChangeBookingUnit
{
    public function handle(BookingRoom $line, RoomUnit $target, ?int $userId = null): BookingRoom
    {
        return DB::transaction(function () use ($line, $target, $userId): BookingRoom {
            /** @var Booking $booking */
            $booking = Booking::query()->lockForUpdate()->findOrFail($line->booking_id);
            /** @var BookingRoom $locked */
            $locked = BookingRoom::query()->with('unit')->lockForUpdate()->findOrFail($line->id);

            if (! $booking->status->holdsNights() || ! $booking->status->isActive()) {
                throw new BookingException('Seule une réservation en cours peut changer d\'unité.');
            }
            if ($target->id === $locked->room_unit_id) {
                throw new BookingException('La réservation est déjà sur cette unité.');
            }
            if ($target->room_id !== $locked->unit->room_id) {
                throw new BookingException('L\'unité doit appartenir à la même chambre.');
            }
            if ($target->status !== UnitStatus::Active) {
                throw new BookingException('Cette unité n\'est pas disponible (maintenance ou retirée).');
            }

            $nights = RoomNight::query()->where('booking_room_id', $locked->id)->orderBy('night')->pluck('night');
            RoomNight::query()->where('booking_room_id', $locked->id)->delete();

            try {
                DB::transaction(function () use ($nights, $target, $locked): void {
                    RoomNight::query()->insert($nights->map(fn ($n) => [
                        'room_unit_id' => $target->id,
                        'night' => $n->toDateString(),
                        'booking_room_id' => $locked->id,
                        'room_block_id' => null,
                        'created_at' => now(),
                    ])->all());
                });
            } catch (UniqueConstraintViolationException) {
                throw new BookingException("L'unité {$target->code} est déjà occupée sur ces dates.");
            }

            $from = $locked->unit->code;
            $locked->forceFill(['room_unit_id' => $target->id])->save();

            $booking->history()->create([
                'from_status' => $booking->status,
                'to_status' => $booking->status,
                'user_id' => $userId,
                'comment' => "{$locked->room_name} : unité {$from} → {$target->code}",
            ]);

            return $locked;
        });
    }
}
