<?php

declare(strict_types=1);

namespace App\Domain\Availability;

use App\Enums\UnitStatus;
use App\Models\Room;
use App\Models\RoomUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lecture seule. La disponibilité n'est jamais stockée : elle est calculée depuis
 * room_units (actives) moins room_nights (occupées). Rien à synchroniser.
 * La garantie finale reste l'index unique room_nights(room_unit_id, night) au moment de l'écriture.
 */
final class AvailabilityService
{
    /** @return Collection<int, RoomUnit> unités libres, la moins utilisée d'abord */
    public function freeUnits(Room $room, StayPeriod $period, ?int $exceptBookingRoomId = null): Collection
    {
        return RoomUnit::query()
            ->where('room_id', $room->id)
            ->where('status', UnitStatus::Active->value)
            ->whereDoesntHave('nights', function (Builder $q) use ($period, $exceptBookingRoomId): void {
                $q->where('night', '>=', $period->checkIn->toDateString())
                    ->where('night', '<', $period->checkOut->toDateString());
                if ($exceptBookingRoomId !== null) {
                    $q->where(fn (Builder $w) => $w->whereNull('booking_room_id')->orWhere('booking_room_id', '<>', $exceptBookingRoomId));
                }
            })
            ->withCount('nights')
            ->orderBy('nights_count')
            ->orderBy('id')
            ->get();
    }

    /**
     * Nombre d'unités libres par chambre, en une requête.
     *
     * @param  list<int>  $roomIds
     * @return array<int, int> room_id => unités libres
     */
    public function freeUnitCounts(array $roomIds, StayPeriod $period): array
    {
        return RoomUnit::query()
            ->whereIn('room_id', $roomIds)
            ->where('status', UnitStatus::Active->value)
            ->whereDoesntHave('nights', fn (Builder $q) => $q
                ->where('night', '>=', $period->checkIn->toDateString())
                ->where('night', '<', $period->checkOut->toDateString()))
            ->selectRaw('room_id, COUNT(*) as c')
            ->groupBy('room_id')
            ->pluck('c', 'room_id')
            ->map(fn ($c) => (int) $c)
            ->all();
    }

    public function isAvailable(Room $room, StayPeriod $period): bool
    {
        return $this->freeUnits($room, $period)->isNotEmpty();
    }

    /**
     * Chambres publiées ayant au moins une unité libre et la capacité demandée.
     *
     * @return Collection<int, Room>
     */
    public function availableRooms(StayPeriod $period, int $adults, int $children = 0): Collection
    {
        return Room::query()
            ->published()
            ->where('max_adults', '>=', $adults)
            ->where('max_guests', '>=', $adults + $children)
            ->whereHas('units', function (Builder $u) use ($period): void {
                $u->where('status', UnitStatus::Active->value)
                    ->whereDoesntHave('nights', fn (Builder $n) => $n
                        ->where('night', '>=', $period->checkIn->toDateString())
                        ->where('night', '<', $period->checkOut->toDateString()));
            })
            ->get();
    }

    /**
     * Occupation par jour pour le calendrier : [date => nb d'unités libres].
     *
     * @return array<string,int>
     */
    public function freeUnitsPerNight(Room $room, StayPeriod $period): array
    {
        $total = $room->units()->where('status', UnitStatus::Active->value)->count();
        $taken = RoomUnit::query()
            ->join('room_nights', 'room_nights.room_unit_id', '=', 'room_units.id')
            ->where('room_units.room_id', $room->id)
            ->where('room_units.status', UnitStatus::Active->value)
            ->where('room_nights.night', '>=', $period->checkIn->toDateString())
            ->where('room_nights.night', '<', $period->checkOut->toDateString())
            ->selectRaw('room_nights.night as d, COUNT(*) as c')
            ->groupBy('room_nights.night')
            ->pluck('c', 'd');

        $out = [];
        foreach ($period->nightDates() as $d) {
            $out[$d] = max(0, $total - (int) ($taken[$d] ?? 0));
        }

        return $out;
    }
}
