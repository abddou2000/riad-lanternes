<?php

namespace Tests\Unit;

use App\Domain\Availability\StayPeriod;
use App\Domain\Pricing\PriceCalculator;
use App\Domain\Pricing\Quote;
use App\Models\Room;
use App\Models\RoomRate;
use Tests\TestCase;

/** Prix nuit par nuit, sans base de données (tarifs passés en mémoire). */
class PriceCalculatorTest extends TestCase
{
    private function room(int $base = 100000): Room
    {
        return (new Room)->forceFill(['id' => 1, 'base_price_cents' => $base]);
    }

    private function rate(string $from, string $to, int $price, int $min = 1): RoomRate
    {
        return (new RoomRate)->forceFill(['room_id' => 1, 'starts_on' => $from, 'ends_on' => $to, 'price_cents' => $price, 'min_nights' => $min]);
    }

    private function quote(array $rates, string $in, string $out): Quote
    {
        return (new PriceCalculator)->quote($this->room(), new StayPeriod($in, $out), collect($rates));
    }

    public function test_without_season_every_night_is_the_base_price(): void
    {
        $q = $this->quote([], '2027-03-01', '2027-03-04');
        $this->assertSame(['2027-03-01' => 100000, '2027-03-02' => 100000, '2027-03-03' => 100000], $q->nightlyPrices);
        $this->assertSame(300000, $q->total()->cents);
        $this->assertSame(3, $q->nights());
        $this->assertSame(1, $q->minNights);
    }

    public function test_season_applies_night_by_night_and_its_end_date_is_excluded(): void
    {
        // saison du 2 au 4 mars : nuits du 2 et du 3 seulement
        $q = $this->quote([$this->rate('2027-03-02', '2027-03-04', 150000)], '2027-03-01', '2027-03-05');
        $this->assertSame([100000, 150000, 150000, 100000], array_values($q->nightlyPrices));
        $this->assertSame(500000, $q->total()->cents);
    }

    public function test_stay_across_two_seasons(): void
    {
        $q = $this->quote([$this->rate('2027-12-20', '2027-12-31', 200000), $this->rate('2027-12-31', '2028-01-02', 300000, 3)], '2027-12-30', '2028-01-03');
        $this->assertSame(['2027-12-30' => 200000, '2027-12-31' => 300000, '2028-01-01' => 300000, '2028-01-02' => 100000], $q->nightlyPrices);
        $this->assertSame(3, $q->minNights, 'le minimum de nuits le plus strict s\'applique');
    }

    public function test_first_matching_rate_wins_when_seasons_overlap(): void
    {
        $q = $this->quote([$this->rate('2027-03-01', '2027-03-10', 120000), $this->rate('2027-03-05', '2027-03-08', 999900)], '2027-03-06', '2027-03-07');
        $this->assertSame([120000], array_values($q->nightlyPrices));
    }

    public function test_rate_starting_on_departure_day_is_ignored(): void
    {
        $q = $this->quote([$this->rate('2027-03-03', '2027-03-10', 500000, 5)], '2027-03-01', '2027-03-03');
        $this->assertSame(200000, $q->total()->cents);
        $this->assertSame(1, $q->minNights);
    }

    public function test_leap_day_is_a_normal_night(): void
    {
        $q = $this->quote([], '2028-02-28', '2028-03-01');
        $this->assertSame(['2028-02-28', '2028-02-29'], array_keys($q->nightlyPrices));
    }
}
