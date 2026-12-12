<?php

namespace Tests\Feature;

use App\Actions\Calendar\DeleteIcalFeed;
use App\Actions\Calendar\SyncIcalFeed;
use App\Domain\Availability\AvailabilityService;
use App\Domain\Availability\StayPeriod;
use App\Domain\Calendar\IcalExporter;
use App\Domain\Calendar\IcalParser;
use App\Models\IcalFeed;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomNight;
use App\Models\User;
use App\Notifications\IcalConflict;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

class IcalSyncTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // pas de DNS dans l'environnement de test : on simule une résolution publique, sauf pour les noms internes
        $this->app->instance('ical.resolver', fn (string $host) => $host === 'intranet.local' ? ['192.168.1.10'] : ['54.0.0.1']);
    }

    private function ics(array $events): string
    {
        $out = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Airbnb Inc//Hosting Calendar//EN\r\n";
        foreach ($events as [$uid, $in, $outDate]) {
            $out .= "BEGIN:VEVENT\r\nDTSTAMP:20261212T120000Z\r\nDTSTART;VALUE=DATE:".str_replace('-', '', $in)
                ."\r\nDTEND;VALUE=DATE:".str_replace('-', '', $outDate)."\r\nSUMMARY:Reserved\r\nUID:{$uid}\r\nEND:VEVENT\r\n";
        }

        return $out."END:VCALENDAR\r\n";
    }

    private function feed(Room $room): IcalFeed
    {
        return IcalFeed::query()->create(['room_unit_id' => $room->units()->firstOrFail()->id, 'name' => 'Airbnb', 'url' => 'https://www.airbnb.com/calendar/ical/1.ics?s=x']);
    }

    private array $remote = ['', 200];

    private function fakeRemote(string $body, int $status = 200): void
    {
        $this->remote = [$body, $status];
        Http::preventStrayRequests();
        Http::fake(['www.airbnb.com/*' => fn () => Http::response($this->remote[0], $this->remote[1], ['Content-Type' => 'text/calendar'])]);
    }

    public function test_parser_handles_folded_lines_datetimes_cancelled_and_past(): void
    {
        $ics = "BEGIN:VCALENDAR\nBEGIN:VEVENT\nUID:a\nDTSTART;VALUE=DATE:20270110\nDTEND;VALUE=DATE:20270113\nSUMMARY:Long\n  folded\nEND:VEVENT\n"
            ."BEGIN:VEVENT\nUID:b\nDTSTART:20270201T150000Z\nDTEND:20270203T100000Z\nEND:VEVENT\n"
            ."BEGIN:VEVENT\nUID:c\nSTATUS:CANCELLED\nDTSTART;VALUE=DATE:20270301\nDTEND;VALUE=DATE:20270302\nEND:VEVENT\n"
            ."BEGIN:VEVENT\nUID:d\nDTSTART;VALUE=DATE:20200101\nDTEND;VALUE=DATE:20200102\nEND:VEVENT\n"
            ."BEGIN:VEVENT\nUID:e\nDTSTART;VALUE=DATE:garbage\nEND:VEVENT\nEND:VCALENDAR\n";
        $events = (new IcalParser)->parse($ics, CarbonImmutable::parse('2026-12-12'));

        $this->assertSame(['a', 'b'], array_map(fn ($e) => $e->uid, $events));
        $this->assertSame('2027-01-13', $events[0]->end->toDateString());
        $this->assertSame('Long folded', $events[0]->summary);
        $this->assertSame('2027-02-03', $events[1]->end->toDateString());
    }

    public function test_parser_rejects_non_calendar(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new IcalParser)->parse('<html>login</html>');
    }

    public function test_sync_creates_blocks_then_is_idempotent_and_follows_changes(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $feed = $this->feed($room);
        $this->fakeRemote($this->ics([['r1', $this->future(3), $this->future(5)], ['r2', $this->future(10), $this->future(12)]]));

        $r = app(SyncIcalFeed::class)->handle($feed);
        $this->assertSame(2, $r['added']);
        $this->assertSame(4, RoomNight::query()->whereNotNull('room_block_id')->count());
        $this->assertSame('ok', $feed->fresh()->last_status);

        $r = app(SyncIcalFeed::class)->handle($feed);
        $this->assertSame([0, 0], [$r['added'], $r['removed']]);

        // r1 annulée, r2 prolongée
        $this->fakeRemote($this->ics([['r2', $this->future(10), $this->future(13)]]));
        $r = app(SyncIcalFeed::class)->handle($feed);
        $this->assertSame([1, 2], [$r['added'], $r['removed']]);
        $this->assertSame(3, RoomNight::query()->count());
        $this->assertFalse(app(AvailabilityService::class)->isAvailable($room, new StayPeriod($this->future(12), $this->future(13))));
    }

    public function test_conflict_never_overwrites_site_booking_and_alerts_reception_once(): void
    {
        Notification::fake();
        $room = Room::factory()->withUnits(1)->create();
        $booking = $this->book($room, $this->future(4), $this->future(6));
        $feed = $this->feed($room);
        $this->fakeRemote($this->ics([['x', $this->future(5), $this->future(7)]]));

        $r = app(SyncIcalFeed::class)->handle($feed);
        $this->assertCount(1, $r['conflicts']);
        $this->assertSame('conflict', $feed->fresh()->last_status);
        $this->assertSame(2, $booking->nights()->count());
        $this->assertSame(0, RoomBlock::query()->count());

        app(SyncIcalFeed::class)->handle($feed); // même conflit : pas de 2e alerte
        Notification::assertSentToTimes(new AnonymousNotifiable, IcalConflict::class, 1);
    }

    public function test_remote_error_is_recorded_and_existing_blocks_are_kept(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $feed = $this->feed($room);
        $this->fakeRemote($this->ics([['r1', $this->future(3), $this->future(5)]]));
        app(SyncIcalFeed::class)->handle($feed);

        $this->fakeRemote('nope', 500);
        app(SyncIcalFeed::class)->handle($feed);
        $this->assertSame('error', $feed->fresh()->last_status);
        $this->assertSame(1, RoomBlock::query()->count()); // une panne ne libère pas les nuits
    }

    public function test_unsafe_urls_are_refused(): void
    {
        foreach (['http://www.airbnb.com/x.ics', 'https://127.0.0.1/x.ics', 'https://10.0.0.5/x', 'https://intranet.local/x.ics', 'file:///etc/passwd'] as $url) {
            try {
                SyncIcalFeed::assertSafeUrl($url);
                $this->fail("accepted {$url}");
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_export_merges_nights_hides_personal_data_and_excludes_own_feed(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $unit = $room->units()->firstOrFail();
        $this->book($room, $this->future(2), $this->future(5));
        $feed = $this->feed($room);
        $this->fakeRemote($this->ics([['r1', $this->future(8), $this->future(9)]]));
        app(SyncIcalFeed::class)->handle($feed);

        $all = app(IcalExporter::class)->export($unit);
        $this->assertSame(2, substr_count($all, 'BEGIN:VEVENT'));
        $this->assertStringContainsString('DTSTART;VALUE=DATE:'.str_replace('-', '', $this->future(2)), $all);
        $this->assertStringContainsString('DTEND;VALUE=DATE:'.str_replace('-', '', $this->future(5)), $all);
        $this->assertStringNotContainsString('Martin', $all);

        $res = $this->get(route('ical.feed', ['token' => $feed->export_token]))->assertOk();
        $this->assertStringContainsString('text/calendar', (string) $res->headers->get('Content-Type'));
        $this->assertSame(1, substr_count($res->getContent(), 'BEGIN:VEVENT'));

        $this->get('/ical/unite/'.str_repeat('a', 40).'.ics')->assertNotFound();
        $this->get(route('ical.unit', ['token' => $unit->ical_token]))->assertOk()->assertSee('BEGIN:VCALENDAR');
    }

    public function test_deleting_feed_releases_future_blocks_and_admin_pages_work(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $room = Room::factory()->withUnits(1)->create();
        $feed = $this->feed($room);
        $this->fakeRemote($this->ics([['r1', $this->future(3), $this->future(5)]]));
        app(SyncIcalFeed::class)->handle($feed);

        $this->get('/admin/calendriers')->assertOk()->assertSee('Airbnb');
        $this->get('/admin/calendriers/'.$feed->id.'/edit')->assertOk()->assertSee($feed->exportUrl(), false);
        $this->get('/admin/planning')->assertOk()->assertSee('Airbnb');

        app(DeleteIcalFeed::class)->handle($feed);
        $this->assertSame(0, RoomNight::query()->count());
        $this->assertSame(0, IcalFeed::query()->count());
    }
}
