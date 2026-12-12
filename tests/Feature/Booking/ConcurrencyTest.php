<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomNight;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Plusieurs clients réservent la même chambre au même moment, dans des processus PHP séparés
 * (vraies connexions MariaDB concurrentes). Une seule réservation doit passer.
 */
class ConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_parallel_requests_for_the_last_unit_create_a_single_booking(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $in = today()->addDays(30)->toDateString();

        $procs = [];
        for ($i = 0; $i < 6; $i++) {
            $p = new Process([PHP_BINARY, base_path('tests/Support/race.php'), (string) $room->id, $in, (string) $i], base_path(), [
                'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => config('database.connections.mariadb.database'),
            ]);
            $p->start();
            $procs[] = $p;
        }
        $out = [];
        foreach ($procs as $p) {
            $p->wait();
            $out[] = trim($p->getOutput()).trim($p->getErrorOutput());
        }

        $this->assertSame(1, Booking::query()->count(), implode("\n", $out));
        $this->assertSame(3, RoomNight::query()->count());
        $this->assertSame(1, count(array_filter($out, fn ($o) => str_starts_with($o, 'OK'))));
        $this->assertSame(5, count(array_filter($out, fn ($o) => str_starts_with($o, 'REFUSED'))), implode("\n", $out));
    }

    public function test_parallel_requests_fill_every_unit_exactly_once(): void
    {
        $room = Room::factory()->withUnits(3)->create();
        $in = today()->addDays(40)->toDateString();

        $procs = [];
        for ($i = 0; $i < 8; $i++) {
            $p = new Process([PHP_BINARY, base_path('tests/Support/race.php'), (string) $room->id, $in, (string) $i], base_path(), [
                'APP_ENV' => 'testing', 'DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => config('database.connections.mariadb.database'),
            ]);
            $p->start();
            $procs[] = $p;
        }
        foreach ($procs as $p) {
            $p->wait();
        }

        $this->assertSame(3, Booking::query()->count());
        $this->assertSame(9, RoomNight::query()->count());
        $this->assertSame(3, RoomNight::query()->distinct()->count('room_unit_id'));
    }
}
