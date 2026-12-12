<?php

namespace Tests\Functional;

use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

/**
 * Sprint P3 — budget de vitesse : chaque page garde un nombre de requêtes SQL borné (pas de « N+1 »),
 * même avec beaucoup de réservations, et un poids HTML raisonnable. Une page qui dépasse fait échouer les tests.
 */
class PerformanceBudgetTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    /** url => [requêtes SQL max, Ko HTML max] */
    private const BUDGET = [
        '/' => [14, 60], '/en' => [14, 60], '/chambres' => [5, 30], '/table' => [8, 40], '/experiences' => [5, 40], '/explorer' => [5, 40], '/infos' => [6, 40],
        'SEARCH' => [8, 40],
        '/admin' => [8, 150], '/admin/bookings' => [8, 260], '/admin/planning' => [10, 220], '/admin/rooms' => [12, 220],
        '/admin/guests' => [6, 220], '/admin/experience-bookings' => [6, 200], '/admin/calendriers' => [6, 150], '/admin/room-blocks' => [8, 200],
    ];

    public function test_every_page_stays_within_its_query_and_weight_budget(): void
    {
        $this->withoutVite();
        Notification::fake();
        $this->seed();
        // beaucoup de données : le nombre de requêtes ne doit pas grandir avec elles
        $rooms = Room::query()->get();
        for ($i = 0; $i < 60; $i++) {
            $this->book($rooms[$i % $rooms->count()], $this->future(2 + intdiv($i, $rooms->count()) * 3), $this->future(4 + intdiv($i, $rooms->count()) * 3), ['email' => "perf$i@example.com"]);
        }
        $admin = User::factory()->admin()->create();
        $report = [];

        foreach (self::BUDGET as $url => [$maxQ, $maxKb]) {
            if ($url === 'SEARCH') {
                $url = '/reserver?check_in='.$this->future(120).'&nights=3&adults=2';
            }
            $admin_ = str_starts_with($url, '/admin');
            $get = fn () => $admin_ ? $this->actingAs($admin)->get($url) : $this->get($url);
            $get(); // vues compilées

            $n = 0;
            DB::listen(function () use (&$n): void {
                $n++;
            });
            $t = microtime(true);
            $res = $get();
            $ms = (int) round((microtime(true) - $t) * 1000);
            DB::getEventDispatcher()->forget(QueryExecuted::class);

            $res->assertOk();
            $kb = (int) ceil(strlen((string) $res->getContent()) / 1024);
            $report[] = sprintf('%-45s %3d requêtes  %4d Ko  %4d ms', $url, $n, $kb, $ms);
            $this->assertLessThanOrEqual($maxQ, $n, "$url : $n requêtes SQL (budget $maxQ)");
            $this->assertLessThanOrEqual($maxKb, $kb, "$url : $kb Ko (budget $maxKb)");
        }
        if (getenv('PERF_REPORT')) {
            fwrite(STDERR, "\n".implode("\n", $report)."\n");
        }
    }
}
