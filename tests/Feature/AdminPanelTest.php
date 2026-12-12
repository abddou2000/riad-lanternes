<?php

namespace Tests\Feature;

use App\Models\Experience;
use App\Models\Menu;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RiadContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RiadContentSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_can_open_every_screen(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::query()->firstOrFail();
        $booking = $this->book($room, $this->future(10), $this->future(12));

        $urls = [
            '/admin', '/admin/reglages',
            '/admin/rooms', '/admin/rooms/create', "/admin/rooms/{$room->slug}/edit",
            '/admin/experiences', '/admin/experiences/create', '/admin/experiences/'.Experience::query()->value('slug').'/edit',
            '/admin/menus', '/admin/menus/create', '/admin/menus/'.Menu::query()->value('id').'/edit',
            '/admin/places', '/admin/reviews', '/admin/faqs', '/admin/guests', '/admin/users',
            '/admin/room-blocks', '/admin/room-blocks/create',
            '/admin/bookings', '/admin/bookings/create', "/admin/bookings/{$booking->id}",
        ];
        foreach ($urls as $u) {
            $this->actingAs($admin)->get($u)->assertOk();
        }
    }

    public function test_reception_sees_bookings_but_not_content_or_settings(): void
    {
        $reception = User::factory()->create(['role' => 'reception']);
        $this->actingAs($reception)->get('/admin/bookings')->assertOk();
        $this->actingAs($reception)->get('/admin/guests')->assertOk();
        $this->actingAs($reception)->get('/admin/room-blocks')->assertOk();
        foreach (['/admin/rooms', '/admin/menus', '/admin/experiences', '/admin/reglages', '/admin/users'] as $u) {
            $this->actingAs($reception)->get($u)->assertForbidden();
        }
    }

    public function test_disabled_account_cannot_enter(): void
    {
        $u = User::factory()->admin()->create(['is_active' => false]);
        $this->actingAs($u)->get('/admin')->assertForbidden();
    }
}
