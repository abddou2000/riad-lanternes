<?php

namespace Tests\Integration;

use App\Actions\Booking\TransitionBooking;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Experience;
use App\Models\ExperienceBooking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomNight;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Symfony\Component\Process\Process;
use Tests\Support\AssertsInvariants;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

/**
 * Sprint 16 — concurrence réelle : N processus PHP séparés, N connexions MariaDB, au même instant.
 */
class ParallelProcessesTest extends TestCase
{
    use AssertsInvariants, BuildsBookings, DatabaseMigrations;

    /** @param list<list<string>> $jobs @return list<string> */
    private function race(array $jobs): array
    {
        $env = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => config('database.connections.mariadb.database'), 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array', 'CACHE_STORE' => 'array'];
        $procs = [];
        foreach ($jobs as $args) {
            $p = new Process([PHP_BINARY, base_path('tests/Support/worker.php'), ...$args], base_path(), $env, null, 60);
            $p->start();
            $procs[] = $p;
        }
        $out = [];
        foreach ($procs as $p) {
            $p->wait();
            $out[] = trim($p->getOutput().$p->getErrorOutput());
        }

        return $out;
    }

    private function hits(array $out, string $prefix): int
    {
        return count(array_filter($out, fn ($o) => str_starts_with($o, $prefix)));
    }

    public function test_bookings_and_closures_race_for_the_same_unit(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $unit = $room->units()->firstOrFail();
        $in = today()->addDays(20)->toDateString();
        $jobs = [];
        for ($i = 0; $i < 4; $i++) {
            $jobs[] = ['book', (string) $room->id, $in, '2', (string) $i];
            $jobs[] = ['block', (string) $unit->id, $in, '2'];
        }
        $out = $this->race($jobs);

        $this->assertSame(1, $this->hits($out, 'OK'), implode("\n", $out));
        $this->assertSame(7, $this->hits($out, 'REFUSED'), implode("\n", $out));
        $this->assertSame(2, RoomNight::query()->count());
        $this->assertSame(1, Booking::query()->count() + RoomBlock::query()->count());
        $this->assertInvariants('réservation vs blocage');
    }

    public function test_overlapping_stays_of_different_lengths(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        $jobs = [];
        foreach ([[20, 3], [21, 2], [22, 3], [19, 4], [21, 1], [20, 2]] as $i => [$d, $n]) {
            $jobs[] = ['book', (string) $room->id, today()->addDays($d)->toDateString(), (string) $n, (string) $i];
        }
        $out = $this->race($jobs);

        // au plus 2 réservations par nuit (2 unités), vérifié nuit par nuit
        foreach (RoomNight::query()->selectRaw('night, COUNT(*) c')->groupBy('night')->pluck('c') as $c) {
            $this->assertLessThanOrEqual(2, (int) $c);
        }
        $this->assertGreaterThanOrEqual(2, $this->hits($out, 'OK'), implode("\n", $out));
        $this->assertInvariants('séjours qui se chevauchent');
    }

    public function test_parallel_invoices_get_continuous_numbers(): void
    {
        $room = Room::factory()->withUnits(6)->create();
        $ids = [];
        for ($i = 0; $i < 6; $i++) {
            $b = $this->book($room, $this->future(10), $this->future(12));
            app(TransitionBooking::class)->handle($b, BookingStatus::Confirmed);
            $ids[] = $b->id;
        }
        $jobs = array_map(fn ($id) => ['invoice', (string) $id], $ids);
        $jobs = array_merge($jobs, array_map(fn ($id) => ['invoice', (string) $id], array_slice($ids, 0, 3))); // doublons simultanés
        $out = $this->race($jobs);

        $this->assertSame(9, $this->hits($out, 'OK'), implode("\n", $out));
        $this->assertSame(6, Invoice::query()->count());
        $this->assertSame(range(1, 6), Invoice::query()->orderBy('sequence')->pluck('sequence')->map(fn ($v) => (int) $v)->all());
        $this->assertInvariants('factures');
    }

    public function test_experience_daily_capacity_is_never_exceeded(): void
    {
        $x = Experience::factory()->create(['is_bookable_alone' => true, 'is_published' => true, 'max_people' => 4, 'daily_capacity' => 6]);
        $day = today()->addDays(9)->toDateString();
        $out = $this->race(array_fill(0, 8, ['experience', (string) $x->id, $day, '2']));

        $this->assertSame(3, $this->hits($out, 'OK'), implode("\n", $out));
        $this->assertSame(6, (int) ExperienceBooking::query()->sum('people'));
    }

    public function test_replayed_bank_callbacks_confirm_only_once(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(10), $this->future(12));
        $p = $b->payments()->forceCreate(['booking_id' => $b->id, 'provider' => 'cmi', 'order_id' => $b->reference.'-AAA', 'amount_cents' => 50000, 'status' => 'pending']);
        $out = $this->race(array_fill(0, 6, ['payment', $p->order_id, '50000', '1']));

        $this->assertSame(6, $this->hits($out, 'OK'), implode("\n", $out));
        $this->assertSame('succeeded', $p->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $b->fresh()->status);
        $this->assertSame(1, BookingStatusHistory::query()->where('booking_id', $b->id)->where('to_status', 'confirmed')->where('from_status', 'pending')->count());
        $this->assertSame(1, Payment::query()->count());
        $this->assertInvariants('paiements');
    }
}
