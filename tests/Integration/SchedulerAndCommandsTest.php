<?php

namespace Tests\Integration;

use App\Enums\BookingStatus;
use App\Models\IcalFeed;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomNight;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

/**
 * Sprint 18 — tâches planifiées (cron Hostinger « schedule:run » chaque minute) et commandes artisan.
 */
class SchedulerAndCommandsTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    /** @return array<string, Event> */
    private function events(): array
    {
        $out = [];
        foreach (app(Schedule::class)->events() as $e) {
            $key = $e instanceof CallbackEvent ? (string) $e->description : (string) preg_replace('/^.*artisan.? /', '', (string) $e->command);
            $out[$key] = $e;
        }

        return $out;
    }

    /** @return list<string> */
    private function dueAt(string $time): array
    {
        Carbon::setTestNow($time);
        $due = array_keys(array_filter($this->events(), fn (Event $e) => $e->isDue($this->app)));
        Carbon::setTestNow();
        sort($due);

        return $due;
    }

    public function test_the_schedule_has_the_three_jobs_with_safe_options(): void
    {
        $ev = $this->events();
        $this->assertCount(3, $ev);
        $this->assertSame('*/5 * * * *', $ev['bookings:expire']->expression);
        $this->assertSame('*/15 * * * *', $ev['ical:sync']->expression);
        $queue = collect($ev)->first(fn ($e, $k) => str_starts_with($k, "'queue:work'") || str_starts_with($k, 'queue:work'));
        $this->assertNotNull($queue, implode(' | ', array_keys($ev)));
        $this->assertSame('* * * * *', $queue->expression);
        $this->assertStringContainsString('--stop-when-empty', $queue->command);
        foreach ($ev as $name => $e) {
            $this->assertTrue($e->withoutOverlapping, "$name doit éviter les chevauchements");
        }
        $this->artisan('schedule:list')->assertSuccessful();
    }

    public function test_which_jobs_run_at_which_minute(): void
    {
        $this->assertCount(1, $this->dueAt('2027-03-01 10:03:00'));
        $this->assertCount(2, $this->dueAt('2027-03-01 10:05:00'));
        $this->assertContains('bookings:expire', $this->dueAt('2027-03-01 10:05:00'));
        $this->assertCount(3, $this->dueAt('2027-03-01 10:30:00'));
        $this->assertContains('ical:sync', $this->dueAt('2027-03-01 00:00:00'));
    }

    public function test_the_scheduled_expiry_job_frees_nights_and_keeps_confirmed_stays(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        $late = $this->book($room, $this->future(5), $this->future(7));
        $late->forceFill(['expires_at' => now()->subMinutes(2)])->save();
        $fresh = $this->book($room, $this->future(5), $this->future(7));
        $fresh->forceFill(['expires_at' => now()->addHour()])->save();

        $this->events()['bookings:expire']->run($this->app);
        $this->events()['bookings:expire']->run($this->app); // relancé : aucun effet de plus

        $this->assertSame(BookingStatus::Expired, $late->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $fresh->fresh()->status);
        $this->assertSame(0, RoomNight::query()->whereIn('booking_room_id', $late->rooms()->pluck('id'))->count());
        $this->assertSame(2, RoomNight::query()->whereIn('booking_room_id', $fresh->rooms()->pluck('id'))->count());
    }

    public function test_ical_sync_command_handles_good_broken_and_inactive_feeds(): void
    {
        $this->app->instance('ical.resolver', fn (string $host) => ['54.0.0.1']);
        Http::preventStrayRequests();
        $in = str_replace('-', '', $this->future(20));
        $out = str_replace('-', '', $this->future(23));
        Http::fake([
            'ok.example.com/*' => Http::response("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nUID:a1\r\nDTSTART;VALUE=DATE:$in\r\nDTEND;VALUE=DATE:$out\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n"),
            'down.example.com/*' => Http::response('erreur', 503),
            '*' => Http::response('', 404),
        ]);
        $units = Room::factory()->withUnits(3)->create()->units()->orderBy('id')->get();
        $ok = IcalFeed::query()->create(['room_unit_id' => $units[0]->id, 'name' => 'Airbnb', 'url' => 'https://ok.example.com/a.ics']);
        $down = IcalFeed::query()->create(['room_unit_id' => $units[1]->id, 'name' => 'Booking', 'url' => 'https://down.example.com/b.ics']);
        IcalFeed::query()->create(['room_unit_id' => $units[2]->id, 'name' => 'Ancien', 'url' => 'https://off.example.com/c.ics', 'is_active' => false]);

        $this->artisan('ical:sync')->expectsOutputToContain('Airbnb : +1')->expectsOutputToContain('Booking')->doesntExpectOutputToContain('Ancien')->assertSuccessful();
        $this->artisan('ical:sync')->expectsOutputToContain('Airbnb : +0 −0')->assertSuccessful();

        $this->assertSame(1, RoomBlock::query()->count());
        $this->assertSame(3, RoomNight::query()->whereNotNull('room_block_id')->count());
        $this->assertNotSame($ok->fresh()->last_status, $down->fresh()->last_status);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'off.example.com'));
    }
}
