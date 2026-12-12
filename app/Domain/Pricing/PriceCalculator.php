<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

use App\Domain\Availability\StayPeriod;
use App\Models\Room;
use App\Models\RoomRate;

/**
 * Calcule le prix côté serveur, nuit par nuit : tarif saisonnier s'il couvre la nuit, sinon prix de base.
 */
final class PriceCalculator
{
    public function quote(Room $room, StayPeriod $period): Quote
    {
        $rates = RoomRate::query()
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
}
