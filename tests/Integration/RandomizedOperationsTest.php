<?php

namespace Tests\Integration;

use App\Actions\Billing\IssueInvoice;
use App\Actions\Booking\ChangeBookingDates;
use App\Actions\Booking\ChangeBookingUnit;
use App\Actions\Booking\CreateBooking;
use App\Actions\Booking\ExpirePendingBookings;
use App\Actions\Booking\TransitionBooking;
use App\Actions\Rooms\BlockRoomUnit;
use App\Actions\Rooms\UnblockRoomUnit;
use App\Domain\Availability\AvailabilityService;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingRequest;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomNight;
use App\Models\RoomUnit;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AssertsInvariants;
use Tests\TestCase;

/**
 * Sprint 15 — test d'intégration « au hasard reproductible » : des centaines d'opérations mélangées
 * (réservations, transitions, dates, unités, blocages, expirations, factures), puis vérification
 * de toutes les règles de cohérence de la base. Graines fixes : un échec se rejoue à l'identique.
 */
class RandomizedOperationsTest extends TestCase
{
    use AssertsInvariants, RefreshDatabase;

    public static function seeds(): array
    {
        return ['graine 11' => [11], 'graine 2026' => [2026], 'graine 777' => [777]];
    }

    /** @dataProvider seeds */
    #[DataProvider('seeds')]
    public function test_random_operation_sequences_keep_the_database_consistent(int $seed): void
    {
        Notification::fake();
        mt_srand($seed);
        $rooms = collect([
            Room::factory()->withUnits(1)->create(['max_guests' => 2, 'max_adults' => 2, 'max_children' => 0]),
            Room::factory()->withUnits(2)->create(['max_guests' => 3, 'max_adults' => 3, 'max_children' => 1]),
            Room::factory()->withUnits(3)->create(['max_guests' => 4, 'max_adults' => 4, 'max_children' => 2]),
        ]);
        $ok = $refused = 0;

        for ($i = 1; $i <= 220; $i++) {
            $op = mt_rand(1, 100);
            try {
                match (true) {
                    $op <= 35 => $this->randomBooking($rooms),
                    $op <= 55 => $this->randomTransition(),
                    $op <= 65 => $this->randomDateChange(),
                    $op <= 72 => $this->randomUnitChange(),
                    $op <= 82 => $this->randomBlock(),
                    $op <= 88 => $this->randomUnblock(),
                    $op <= 93 => $this->randomExpire(),
                    default => $this->randomInvoice(),
                };
                $ok++;
            } catch (BookingException|\InvalidArgumentException) {
                $refused++; // refus métier attendu : la base doit rester intacte
            }
            if ($i % 20 === 0) {
                $this->assertInvariants("graine {$seed}, opération {$i}");
            }
        }

        $this->assertGreaterThan(60, $ok, "trop peu d'opérations réussies ({$ok})");
        $this->assertGreaterThan(5, $refused, 'aucun refus : le scénario ne teste pas les conflits');
        $this->assertAvailabilityMatchesNights($rooms->all());
    }

    private function day(int $max = 40): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays(mt_rand(1, $max));
    }

    private function randomBooking($rooms): void
    {
        $room = $rooms->random();
        $in = $this->day();
        app(CreateBooking::class)->handle(new BookingRequest(
            period: new StayPeriod($in, $in->addDays(mt_rand(1, 5))),
            adults: mt_rand(1, 2), children: 0, roomIds: [$room->id],
            guest: ['first_name' => 'R', 'last_name' => 'N'.mt_rand(1, 9999), 'email' => 'r'.mt_rand(1, 9999).'@example.com'],
            source: BookingSource::Website,
            initialStatus: mt_rand(0, 1) ? BookingStatus::Pending : BookingStatus::Confirmed,
        ));
    }

    private function pick(): ?Booking
    {
        $ids = Booking::query()->pluck('id')->all();

        return $ids ? Booking::query()->find($ids[mt_rand(0, count($ids) - 1)]) : null;
    }

    private function randomTransition(): void
    {
        $b = $this->pick() ?? throw new BookingException('vide');
        $targets = $b->status->allowedTransitions();
        if ($targets === []) {
            throw new BookingException('final');
        }
        app(TransitionBooking::class)->handle($b, $targets[mt_rand(0, count($targets) - 1)]);
    }

    private function randomDateChange(): void
    {
        $b = $this->pick() ?? throw new BookingException('vide');
        $in = $this->day();
        app(ChangeBookingDates::class)->handle($b, new StayPeriod($in, $in->addDays(mt_rand(1, 4))));
    }

    private function randomUnitChange(): void
    {
        $b = $this->pick() ?? throw new BookingException('vide');
        $line = $b->rooms()->with('unit')->first() ?? throw new BookingException('sans ligne');
        $target = RoomUnit::query()->where('room_id', $line->unit->room_id)->inRandomOrder(mt_rand())->first();
        app(ChangeBookingUnit::class)->handle($line, $target);
    }

    private function randomBlock(): void
    {
        $unit = RoomUnit::query()->inRandomOrder(mt_rand())->firstOrFail();
        $in = $this->day();
        app(BlockRoomUnit::class)->handle($unit, new StayPeriod($in, $in->addDays(mt_rand(1, 3))), 'test');
    }

    private function randomUnblock(): void
    {
        $blk = RoomBlock::query()->inRandomOrder(mt_rand())->first() ?? throw new BookingException('aucun blocage');
        app(UnblockRoomUnit::class)->handle($blk);
    }

    private function randomExpire(): void
    {
        Booking::query()->where('status', BookingStatus::Pending->value)->inRandomOrder(mt_rand())->limit(1)
            ->update(['expires_at' => now()->subMinute()]);
        app(ExpirePendingBookings::class)->handle();
    }

    private function randomInvoice(): void
    {
        $b = $this->pick() ?? throw new BookingException('vide');
        app(IssueInvoice::class)->handle($b);
    }

    /** La disponibilité calculée doit être exactement « unités actives − nuits occupées ». */
    private function assertAvailabilityMatchesNights(array $rooms): void
    {
        $svc = app(AvailabilityService::class);
        foreach ($rooms as $room) {
            for ($d = 1; $d <= 40; $d += 3) {
                $day = CarbonImmutable::today()->addDays($d);
                $period = new StayPeriod($day, $day->addDay());
                $taken = RoomNight::query()->whereIn('room_unit_id', $room->units()->pluck('id'))->whereDate('night', $day->toDateString())->count();
                $this->assertSame($room->units()->where('status', 'active')->count() - $taken, $svc->freeUnits($room, $period)->count(), "dispo {$room->id} {$day->toDateString()}");
            }
        }
    }
}
