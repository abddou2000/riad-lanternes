<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

use App\Domain\Availability\StayPeriod;
use App\Models\Room;
use App\Models\RoomRate;
use Illuminate\Support\Collection;

/**
 * Calcule le prix côté serveur, nuit par nuit : tarif saisonnier s'il couvre la nuit, sinon prix de base.
 */
final class PriceCalculator
{
    /** @param Collection<int, RoomRate>|null $rates tarifs déjà chargés (évite une requête par chambre) */
    public function quote(Room $room, StayPeriod $period, ?Collection $rates = null): Quote
    {
        $rates ??= RoomRate::query()
            ->where('room_id', $room->id)
            ->where('starts_on', '<', $period->checkOut->toDateString())
            ->where('ends_on', '>', $period->checkIn->toDateString())
            ->orderBy('starts_on')
            ->get();

        $prices = [];
        $minNights = 1;
        foreach ($period->nights() as $night) {
            $rate = $rates->first(fn (RoomRate $r) => $r->starts_on->lessThanOrEqualTo($night) && $r->ends_on->greaterThan($night));
            $prices[$night->toDateString()] = $rate !== null ? $rate->price_cents : $room->base_price_cents;
            if ($rate !== null) {
                $minNights = max($minNights, $rate->min_nights);
            }
        }

        return new Quote($prices, $minNights);
    }

    /**
     * Devis de plusieurs chambres en une seule requête.
     *
     * @param  iterable<Room>  $rooms
     * @return array<int, Quote> room_id => devis
     */
    public function quoteMany(iterable $rooms, StayPeriod $period): array
    {
        $rooms = collect($rooms);
        $all = RoomRate::query()
            ->whereIn('room_id', $rooms->pluck('id'))
            ->where('starts_on', '<', $period->checkOut->toDateString())
            ->where('ends_on', '>', $period->checkIn->toDateString())
            ->orderBy('starts_on')
            ->get()
            ->groupBy('room_id');

        return $rooms->mapWithKeys(fn (Room $r) => [$r->id => $this->quote($r, $period, $all->get($r->id, collect()))])->all();
    }
}
