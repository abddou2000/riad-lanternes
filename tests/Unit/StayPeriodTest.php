<?php

namespace Tests\Unit;

use App\Domain\Availability\StayPeriod;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class StayPeriodTest extends TestCase
{
    public function test_departure_day_is_excluded(): void
    {
        $p = new StayPeriod('2027-04-10', '2027-04-13');
        $this->assertSame(3, $p->nightsCount());
        $this->assertSame(['2027-04-10', '2027-04-11', '2027-04-12'], $p->nightDates());
    }

    public function test_from_nights(): void
    {
        $p = StayPeriod::fromNights('2027-12-30', 3);
        $this->assertSame('2028-01-02', $p->checkOut->toDateString());
    }

    public function test_same_day_departure_and_arrival_do_not_overlap(): void
    {
        $a = new StayPeriod('2027-04-10', '2027-04-13');
        $b = new StayPeriod('2027-04-13', '2027-04-15');
        $c = new StayPeriod('2027-04-12', '2027-04-14');
        $this->assertFalse($a->overlaps($b));
        $this->assertFalse($b->overlaps($a), 'dans les deux sens');
        $this->assertTrue($a->overlaps($c));
        $this->assertTrue($c->overlaps($a));
    }

    public function test_exactly_thirty_nights_is_allowed(): void
    {
        $this->assertSame(30, (new StayPeriod('2027-04-01', '2027-05-01'))->nightsCount());
    }

    public function test_checkout_before_checkin_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new StayPeriod('2027-04-10', '2027-04-10');
    }

    public function test_too_long_stay_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        StayPeriod::fromNights('2027-04-10', StayPeriod::MAX_NIGHTS + 1);
    }

    public function test_equality(): void
    {
        $a = new StayPeriod('2027-04-10', '2027-04-12');
        $this->assertTrue($a->equals(new StayPeriod('2027-04-10', '2027-04-12')));
        $this->assertFalse($a->equals(new StayPeriod('2027-04-10', '2027-04-13')));
        $this->assertFalse($a->equals(new StayPeriod('2027-04-09', '2027-04-12')));
    }
}
