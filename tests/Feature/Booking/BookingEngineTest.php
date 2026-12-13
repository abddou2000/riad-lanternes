<?php

namespace Tests\Feature\Booking;

use App\Actions\Booking\ChangeBookingDates;
use App\Actions\Booking\ExpirePendingBookings;
use App\Actions\Booking\TransitionBooking;
use App\Actions\Rooms\BlockRoomUnit;
use App\Actions\Rooms\DeleteRoom;
use App\Actions\Rooms\DeleteRoomUnit;
use App\Actions\Rooms\UnblockRoomUnit;
use App\Domain\Availability\AvailabilityService;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\UnitStatus;
use App\Models\Booking;
use App\Models\Experience;
use App\Models\Room;
use App\Models\RoomNight;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

class BookingEngineTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    public function test_a_booking_holds_one_row_per_night_and_snapshots_the_price(): void
    {
        $room = Room::factory()->withUnits(1)->create(['base_price_cents' => 140000]);
        $b = $this->book($room, $this->future(10), $this->future(13));

        $this->assertSame(BookingStatus::Pending, $b->status);
        $this->assertNotNull($b->expires_at);
        $this->assertSame(420000, $b->total_cents);
        $this->assertSame(3, RoomNight::query()->count());
        $this->assertMatchesRegularExpression('/^LNT-[A-Z2-9]{6}$/', $b->reference);
        $this->assertCount(1, $b->history);

        $room->update(['base_price_cents' => 999900]);
        $this->assertSame(420000, $b->fresh()->total_cents, 'Changer le prix ne touche pas une réservation existante');
    }

    public function test_overbooking_is_impossible(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $this->book($room, $this->future(10), $this->future(13));

        $this->expectException(BookingException::class);
        $this->book($room, $this->future(12), $this->future(14));
    }

    public function test_back_to_back_stays_are_allowed(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $this->book($room, $this->future(10), $this->future(13));
        $b = $this->book($room, $this->future(13), $this->future(15));
        $this->assertSame(BookingStatus::Pending, $b->status);
    }

    public function test_back_to_back_works_when_the_later_stay_is_booked_first(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $this->book($room, $this->future(13), $this->future(15));
        $b = $this->book($room, $this->future(10), $this->future(13));
        $this->assertSame(BookingStatus::Pending, $b->status);
        $this->assertTrue(app(AvailabilityService::class)->isAvailable($room, new StayPeriod($this->future(15), $this->future(16))));
    }

    public function test_search_respects_adult_and_total_capacity_exactly(): void
    {
        $family = Room::factory()->withUnits(1)->create(['max_adults' => 2, 'max_children' => 1, 'max_guests' => 3]);
        $kids = Room::factory()->withUnits(1)->create(['max_adults' => 1, 'max_children' => 2, 'max_guests' => 3]);
        $p = new StayPeriod($this->future(10), $this->future(12));
        $ids = fn (int $a, int $c) => app(AvailabilityService::class)->availableRooms($p, $a, $c)->pluck('id')->sort()->values()->all();
        $this->assertSame([$family->id], $ids(2, 1), 'pile à la capacité : proposée ; 2 adultes : pas la chambre à 1 adulte');
        $this->assertSame([], $ids(2, 2), 'une personne de trop');
        $this->assertSame([], $ids(3, 0));
        $this->assertSame(collect([$family->id, $kids->id])->sort()->values()->all(), $ids(1, 2));
    }

    public function test_pending_hold_duration_comes_from_the_settings(): void
    {
        app(Settings::class)->set(['pending_hold_hours' => 6]);
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(10), $this->future(12));
        $this->assertEqualsWithDelta(now()->addHours(6)->timestamp, $b->expires_at->timestamp, 5);
    }

    public function test_second_unit_is_used_when_first_is_taken(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        $a = $this->book($room, $this->future(10), $this->future(13));
        $b = $this->book($room, $this->future(11), $this->future(12));
        $this->assertNotSame($a->rooms()->first()->room_unit_id, $b->rooms()->first()->room_unit_id);

        $this->assertFalse(app(AvailabilityService::class)->isAvailable($room, new StayPeriod($this->future(11), $this->future(12))));
    }

    public function test_two_units_of_the_same_room_in_one_booking(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        $b = $this->book($room, $this->future(5), $this->future(7), ['roomIds' => [$room->id, $room->id], 'adults' => 4]);
        $this->assertSame(2, $b->rooms()->count());
        $this->assertSame(4, RoomNight::query()->count());
    }

    public function test_failed_booking_leaves_no_trace(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $other = Room::factory()->withUnits(1)->create();
        $this->book($other, $this->future(10), $this->future(12));

        try {
            // première chambre libre, deuxième prise → tout doit être annulé
            $this->book($room, $this->future(10), $this->future(12), ['roomIds' => [$room->id, $other->id], 'adults' => 2]);
            $this->fail('Exception attendue');
        } catch (BookingException) {
        }
        $this->assertSame(1, Booking::query()->count());
        $this->assertSame(2, RoomNight::query()->count());
    }

    public function test_cancel_and_expire_free_the_nights(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $a = $this->book($room, $this->future(10), $this->future(13));
        app(TransitionBooking::class)->handle($a, BookingStatus::Cancelled, null, 'Client');
        $this->assertSame(0, RoomNight::query()->count());

        $b = $this->book($room, $this->future(10), $this->future(13));
        $b->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->assertSame(1, app(ExpirePendingBookings::class)->handle());
        $this->assertSame(BookingStatus::Expired, $b->fresh()->status);
        $this->assertSame(0, RoomNight::query()->count());
        $this->book($room, $this->future(10), $this->future(13)); // de nouveau réservable
    }

    public function test_confirmed_booking_does_not_expire(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(10), $this->future(13));
        app(TransitionBooking::class)->handle($b, BookingStatus::Confirmed);
        $this->assertNull($b->fresh()->expires_at);
        $this->assertSame(0, app(ExpirePendingBookings::class)->handle());
        $this->assertSame(3, RoomNight::query()->count());
    }

    public function test_invalid_transition_is_refused(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(10), $this->future(13));
        app(TransitionBooking::class)->handle($b, BookingStatus::Cancelled);

        $this->expectException(BookingException::class);
        app(TransitionBooking::class)->handle($b, BookingStatus::Confirmed);
    }

    public function test_completed_stay_keeps_occupancy_history(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(1), $this->future(3), ['status' => BookingStatus::Confirmed, 'source' => BookingSource::Phone]);
        app(TransitionBooking::class)->handle($b, BookingStatus::CheckedIn);
        app(TransitionBooking::class)->handle($b, BookingStatus::Completed);
        $this->assertSame(2, RoomNight::query()->count());
        $this->assertCount(3, $b->fresh()->history);
    }

    public function test_idempotency_key_prevents_double_submission(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        $key = (string) Str::uuid();
        $a = $this->book($room, $this->future(10), $this->future(13), ['key' => $key]);
        $b = $this->book($room, $this->future(10), $this->future(13), ['key' => $key]);
        $this->assertSame($a->id, $b->id);
        $this->assertSame(1, Booking::query()->count());
    }

    public function test_capacity_and_date_rules(): void
    {
        $room = Room::factory()->withUnits(1)->create(['max_adults' => 2, 'max_children' => 1, 'max_guests' => 3]);
        foreach ([
            fn () => $this->book($room, $this->future(10), $this->future(12), ['adults' => 3]),
            fn () => $this->book($room, $this->future(10), $this->future(12), ['adults' => 2, 'children' => 2]),
            fn () => $this->book($room, today()->subDay()->toDateString(), $this->future(2)),
            fn () => $this->book($room, today()->addMonths(19)->toDateString(), today()->addMonths(19)->addDay()->toDateString()),
        ] as $i => $fn) {
            try {
                $fn();
                $this->fail("Règle {$i} non appliquée");
            } catch (BookingException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_unpublished_room_is_not_bookable_online(): void
    {
        $room = Room::factory()->withUnits(1)->create(['is_published' => false]);
        $this->expectException(BookingException::class);
        $this->book($room, $this->future(10), $this->future(12));
    }

    public function test_seasonal_rate_and_min_nights(): void
    {
        $room = Room::factory()->withUnits(1)->create(['base_price_cents' => 100000]);
        $room->rates()->create(['starts_on' => $this->future(11), 'ends_on' => $this->future(13), 'price_cents' => 150000, 'min_nights' => 2]);

        $b = $this->book($room, $this->future(10), $this->future(13)); // 1000 + 1500 + 1500
        $this->assertSame(400000, $b->total_cents);

        // autre chambre libre avec la même saison : refus dû UNIQUEMENT au minimum de nuits
        $free = Room::factory()->withUnits(1)->create(['base_price_cents' => 100000]);
        $free->rates()->create(['starts_on' => $this->future(11), 'ends_on' => $this->future(13), 'price_cents' => 150000, 'min_nights' => 2]);
        try {
            $this->book($free, $this->future(12), $this->future(13));
            $this->fail('1 nuit acceptée alors que la saison en demande 2');
        } catch (BookingException $e) {
            $this->assertStringContainsString('au moins 2 nuits', $e->getMessage());
        }
        $this->assertSame(2, $this->book($free, $this->future(11), $this->future(13))->rooms->first()->nights);
    }

    public function test_extras_are_priced_server_side(): void
    {
        $room = Room::factory()->withUnits(1)->create(['base_price_cents' => 100000]);
        $hammam = Experience::factory()->create(['price_cents' => 45000, 'price_unit' => 'per_person']);
        $atlas = Experience::factory()->create(['price_cents' => 150000, 'price_unit' => 'per_vehicle']);

        $b = $this->book($room, $this->future(10), $this->future(11), ['extras' => [
            ['experience_id' => $hammam->id, 'quantity' => 2],
            ['experience_id' => $atlas->id, 'quantity' => 5],
        ]]);
        $this->assertSame(90000 + 150000, $b->extras_total_cents);
        $this->assertSame(100000 + 240000, $b->total_cents);
    }

    public function test_change_dates_moves_nights_atomically(): void
    {
        $room = Room::factory()->withUnits(1)->create(['base_price_cents' => 100000]);
        $a = $this->book($room, $this->future(10), $this->future(12));
        $this->book($room, $this->future(20), $this->future(22));

        app(ChangeBookingDates::class)->handle($a, new StayPeriod($this->future(11), $this->future(14)));
        $a->refresh();
        $this->assertSame($this->future(11), $a->check_in->toDateString());
        $this->assertSame(300000, $a->total_cents);
        $this->assertSame(5, RoomNight::query()->count());

        try {
            app(ChangeBookingDates::class)->handle($a, new StayPeriod($this->future(19), $this->future(21)));
            $this->fail('Conflit attendu');
        } catch (BookingException) {
        }
        $a->refresh();
        $this->assertSame($this->future(11), $a->check_in->toDateString(), 'Rien ne change si le déplacement échoue');
        $this->assertSame(3, RoomNight::query()->whereIn('booking_room_id', $a->rooms()->pluck('id'))->count());
    }

    public function test_blocks_conflict_with_bookings_and_can_be_lifted(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $unit = $room->units()->first();
        $this->book($room, $this->future(10), $this->future(12));

        try {
            app(BlockRoomUnit::class)->handle($unit, new StayPeriod($this->future(11), $this->future(15)), 'Peinture');
            $this->fail('Conflit attendu');
        } catch (BookingException $e) {
            $this->assertStringContainsString('déjà occupées', $e->getMessage());
        }

        $block = app(BlockRoomUnit::class)->handle($unit, new StayPeriod($this->future(12), $this->future(15)), 'Peinture');
        $this->assertFalse(app(AvailabilityService::class)->isAvailable($room, new StayPeriod($this->future(13), $this->future(14))));
        app(UnblockRoomUnit::class)->handle($block);
        $this->assertTrue(app(AvailabilityService::class)->isAvailable($room, new StayPeriod($this->future(13), $this->future(14))));
    }

    public function test_room_or_unit_with_future_bookings_cannot_be_removed(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        $b = $this->book($room, $this->future(10), $this->future(12));
        $usedUnit = $b->rooms()->first()->unit;
        $freeUnit = $room->units()->where('id', '<>', $usedUnit->id)->first();

        $this->assertNotNull(DeleteRoom::blockingReason($room));
        $this->assertNotNull(DeleteRoomUnit::blockingReason($usedUnit));

        app(DeleteRoomUnit::class)->handle($freeUnit); // jamais utilisée → supprimée
        $this->assertModelMissing($freeUnit);

        app(TransitionBooking::class)->handle($b, BookingStatus::Cancelled);
        app(DeleteRoom::class)->handle($room);
        $this->assertSoftDeleted($room);
    }

    public function test_maintenance_unit_is_not_offered(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $room->units()->first()->update(['status' => UnitStatus::Maintenance]);
        $this->expectException(BookingException::class);
        $this->book($room, $this->future(10), $this->future(12));
    }
}
