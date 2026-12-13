<?php

namespace Tests\Unit;

use App\Domain\Calendar\IcalParser;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/** Calendriers Airbnb / Booking : formats réels et calendriers abîmés. */
class IcalParserTest extends TestCase
{
    private function cal(string ...$events): string
    {
        return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\n".implode('', array_map(fn ($e) => "BEGIN:VEVENT\r\n$e\r\nEND:VEVENT\r\n", $events))."END:VCALENDAR\r\n";
    }

    private function parse(string $ics, ?string $notBefore = null): array
    {
        return (new IcalParser)->parse($ics, $notBefore ? CarbonImmutable::parse($notBefore) : null);
    }

    public function test_airbnb_style_event(): void
    {
        $e = $this->parse($this->cal("DTEND;VALUE=DATE:20270315\r\nDTSTART;VALUE=DATE:20270312\r\nUID:abc@airbnb.com\r\nSUMMARY:Reserved"))[0];
        $this->assertSame('abc@airbnb.com', $e->uid);
        $this->assertSame('2027-03-12', $e->start->toDateString());
        $this->assertSame('2027-03-15', $e->end->toDateString());
        $this->assertSame('Reserved', $e->summary);
    }

    public function test_folded_lines_and_bare_newlines_are_understood(): void
    {
        $ics = "BEGIN:VCALENDAR\nBEGIN:VEVENT\nUID:very-long-\n uid@booking.com\nDTSTART:20270401\nDTEND:20270403\nEND:VEVENT\nEND:VCALENDAR";
        $this->assertSame('very-long-uid@booking.com', $this->parse($ics)[0]->uid);
    }

    public function test_datetime_with_timezone_keeps_the_day(): void
    {
        $e = $this->parse($this->cal("UID:t\r\nDTSTART;TZID=Africa/Casablanca:20270501T140000\r\nDTEND;TZID=Africa/Casablanca:20270503T110000"))[0];
        $this->assertSame(['2027-05-01', '2027-05-03'], [$e->start->toDateString(), $e->end->toDateString()]);
    }

    public function test_cancelled_invalid_and_endless_events_are_skipped(): void
    {
        $events = $this->parse($this->cal(
            "UID:c\r\nSTATUS:CANCELLED\r\nDTSTART:20270101\r\nDTEND:20270103",
            "UID:no-start\r\nDTEND:20270103",
            "UID:bad-date\r\nDTSTART:20270231\r\nDTEND:20270303",
            "UID:too-long\r\nDTSTART:20270101\r\nDTEND:20290101",
            "UID:ok\r\nDTSTART:20270101\r\nDTEND:20270102",
        ));
        $this->assertSame(['ok'], array_map(fn ($e) => $e->uid, $events));
    }

    public function test_missing_or_backwards_end_means_one_night(): void
    {
        $events = $this->parse($this->cal("UID:a\r\nDTSTART:20270610", "UID:b\r\nDTSTART:20270610\r\nDTEND:20270608"));
        foreach ($events as $e) {
            $this->assertSame('2027-06-11', $e->end->toDateString());
        }
    }

    public function test_past_events_and_duplicate_uids_are_dropped(): void
    {
        $events = $this->parse($this->cal(
            "UID:old\r\nDTSTART:20261201\r\nDTEND:20261205",
            "UID:dup\r\nDTSTART:20270101\r\nDTEND:20270102",
            "UID:dup\r\nDTSTART:20270201\r\nDTEND:20270202",
        ), '2026-12-13');
        $this->assertSame(['dup'], array_map(fn ($e) => $e->uid, $events));
        $this->assertSame('2027-01-01', $events[0]->start->toDateString());
    }

    public function test_event_ending_exactly_today_is_already_over(): void
    {
        $events = $this->parse($this->cal("UID:ends-today\r\nDTSTART:20261210\r\nDTEND:20261213", "UID:ends-tomorrow\r\nDTSTART:20261210\r\nDTEND:20261214"), '2026-12-13');
        $this->assertSame(['ends-tomorrow'], array_map(fn ($e) => $e->uid, $events));
    }

    public function test_event_without_uid_gets_a_stable_one(): void
    {
        $a = $this->parse($this->cal("DTSTART:20270701\r\nDTEND:20270704"))[0]->uid;
        $b = $this->parse($this->cal("DTSTART:20270701\r\nDTEND:20270704"))[0]->uid;
        $this->assertSame($a, $b);
        $this->assertNotSame('', $a);
    }

    public function test_long_summary_is_cut_and_hostile_text_kept_as_text(): void
    {
        $e = $this->parse($this->cal("UID:x\r\nDTSTART:20270801\r\nDTEND:20270802\r\nSUMMARY:".str_repeat('<b>', 100)))[0];
        $this->assertSame(120, mb_strlen($e->summary));
    }

    public function test_html_page_instead_of_calendar_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->parse('<html><body>Login required</body></html>');
    }

    public function test_empty_calendar_gives_no_event(): void
    {
        $this->assertSame([], $this->parse("BEGIN:VCALENDAR\r\nEND:VCALENDAR"));
    }

    public function test_lines_without_colon_are_ignored(): void
    {
        $in = CarbonImmutable::today()->addDays(10)->format('Ymd');
        $out = CarbonImmutable::today()->addDays(12)->format('Ymd');
        $events = $this->parse("BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nligne cassée sans deux-points\r\nUID:z\r\nDTSTART;VALUE=DATE:$in\r\nDTEND;VALUE=DATE:$out\r\nEND:VEVENT\r\nEND:VCALENDAR");
        $this->assertCount(1, $events);
    }
}
