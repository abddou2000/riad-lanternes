<?php

namespace Tests\Feature\Database;

use App\Models\Guest;
use App\Models\Room;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Les règles de cohérence sont garanties par la base elle-même, pas seulement par le PHP.
 */
class ConstraintsTest extends TestCase
{
    use RefreshDatabase;

    private function assertRejected(callable $fn): void
    {
        try {
            DB::transaction(fn () => $fn());
            $this->fail('La base aurait dû refuser cette écriture.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }

    private function booking(array $over = []): array
    {
        return array_merge([
            'reference' => 'LNT-TEST'.random_int(10, 99), 'guest_id' => Guest::factory()->create()->id, 'status' => 'confirmed',
            'check_in' => '2027-05-10', 'check_out' => '2027-05-12', 'adults' => 2, 'children' => 0,
            'rooms_total_cents' => 1000, 'extras_total_cents' => 0, 'total_cents' => 1000, 'currency' => 'MAD',
            'source' => 'website', 'public_token' => bin2hex(random_bytes(10)), 'created_at' => now(), 'updated_at' => now(),
        ], $over);
    }

    public function test_checkout_must_be_after_checkin(): void
    {
        $this->assertRejected(fn () => DB::table('bookings')->insert($this->booking(['check_out' => '2027-05-10'])));
    }

    public function test_total_must_equal_rooms_plus_extras(): void
    {
        $this->assertRejected(fn () => DB::table('bookings')->insert($this->booking(['total_cents' => 999])));
    }

    public function test_pending_booking_must_expire(): void
    {
        $this->assertRejected(fn () => DB::table('bookings')->insert($this->booking(['status' => 'pending', 'expires_at' => null])));
    }

    public function test_unknown_status_is_rejected(): void
    {
        $this->assertRejected(fn () => DB::table('bookings')->insert($this->booking(['status' => 'paid'])));
    }

    public function test_same_unit_cannot_be_occupied_twice_the_same_night(): void
    {
        $unit = Room::factory()->withUnits(1)->create()->units()->first();
        $block = DB::table('room_blocks')->insertGetId(['room_unit_id' => $unit->id, 'starts_on' => '2027-05-10', 'ends_on' => '2027-05-11']);
        DB::table('room_nights')->insert(['room_unit_id' => $unit->id, 'night' => '2027-05-10', 'room_block_id' => $block]);

        $this->assertRejected(fn () => DB::table('room_nights')->insert(['room_unit_id' => $unit->id, 'night' => '2027-05-10', 'room_block_id' => $block]));
    }

    public function test_a_night_belongs_to_exactly_one_owner(): void
    {
        $unit = Room::factory()->withUnits(1)->create()->units()->first();
        $this->assertRejected(fn () => DB::table('room_nights')->insert(['room_unit_id' => $unit->id, 'night' => '2027-05-10']));
    }

    public function test_room_with_units_cannot_be_hard_deleted(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        $this->assertRejected(fn () => DB::table('rooms')->where('id', $room->id)->delete());
    }

    public function test_room_capacity_rules(): void
    {
        $this->assertRejected(fn () => Room::factory()->create(['max_adults' => 0]));
        $this->assertRejected(fn () => Room::factory()->create(['max_adults' => 2, 'max_children' => 0, 'max_guests' => 3]));
        $this->assertRejected(fn () => Room::factory()->create(['base_price_cents' => 0]));
    }

    public function test_unit_codes_are_unique_per_room(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $this->assertRejected(fn () => $room->units()->create(['code' => '1']));
    }

    public function test_rate_period_must_be_valid(): void
    {
        $room = Room::factory()->create();
        $this->assertRejected(fn () => $room->rates()->create(['starts_on' => '2027-07-01', 'ends_on' => '2027-06-01', 'price_cents' => 1000]));
    }

    public function test_menu_meal_type_is_constrained(): void
    {
        $this->assertRejected(fn () => DB::table('menus')->insert(['meal_type' => 'snack', 'name' => 'X']));
    }
}
