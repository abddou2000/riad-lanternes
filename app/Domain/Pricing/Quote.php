<?php

declare(strict_types=1);

namespace App\Domain\Pricing;

/**
 * Devis d'une chambre pour une période : prix nuit par nuit, figé ensuite dans booking_rooms.
 */
final readonly class Quote
{
    /**
     * @param  array<string,int>  $nightlyPrices  date Y-m-d => centimes
     */
    public function __construct(
        public array $nightlyPrices,
        public int $minNights,
    ) {}

    public function total(): Money
    {
        return Money::mad(array_sum($this->nightlyPrices));
    }

    public function nights(): int
    {
        return count($this->nightlyPrices);
    }
}
