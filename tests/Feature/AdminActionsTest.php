<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\UnitStatus;
use App\Filament\Pages\SettingsPage;
use App\Filament\Resources\Bookings\Pages\CreateBooking;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Rooms\Pages\CreateRoom;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Filament\Resources\Rooms\RelationManagers\UnitsRelationManager;
use App\Models\Booking;
use App\Models\Menu;
use App\Models\Room;
use App\Models\RoomNight;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

class AdminActionsTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_create_room_with_price_in_mad_stores_cents_and_one_unit(): void
    {
        Livewire::test(CreateRoom::class)
            ->fillForm([
                'name' => 'Laymoun', 'slug' => 'laymoun', 'type' => 'Chambre double', 'max_adults' => 2, 'max_children' => 1,
                'max_guests' => 3, 'base_price_cents' => '1650', 'photo_position' => '50% 50%', 'position' => 3, 'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $room = Room::query()->where('slug', 'laymoun')->firstOrFail();
        $this->assertSame(165000, $room->base_price_cents);
        $this->assertSame(1, $room->units()->count());
    }

    public function test_invalid_capacity_is_refused_by_the_form(): void
    {
        Livewire::test(CreateRoom::class)
            ->fillForm(['name' => 'X', 'slug' => 'x', 'type' => 'Double', 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 4, 'base_price_cents' => '1000', 'position' => 0])
            ->call('create')
            ->assertHasFormErrors(['max_guests']);
    }

    public function test_units_can_be_added_and_used_ones_cannot_be_removed(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(5), $this->future(7));
        $unit = $b->rooms()->first()->unit;

        Livewire::test(UnitsRelationManager::class, ['ownerRecord' => $room, 'pageClass' => EditRoom::class])
            ->callTableAction('create', data: ['code' => '2'])
            ->callTableAction('remove', $unit);

        $this->assertSame(2, $room->units()->count());
        $this->assertSame(UnitStatus::Active, $unit->fresh()->status, 'Unité réservée non retirée');
    }

    public function test_reception_confirms_and_cancels_from_the_booking_page(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(5), $this->future(7));

        Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])->callAction('to_confirmed');
        $this->assertSame(BookingStatus::Confirmed, $b->fresh()->status);

        Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])->callAction('to_cancelled', data: ['comment' => 'Client malade']);
        $this->assertSame(BookingStatus::Cancelled, $b->fresh()->status);
        $this->assertSame(0, RoomNight::query()->count());
    }

    public function test_manual_booking_uses_the_same_engine(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $this->book($room, $this->future(5), $this->future(7));

        $data = ['check_in' => $this->future(6), 'check_out' => $this->future(8), 'adults' => 2, 'children' => 0, 'room_ids' => [$room->id],
            'source' => 'phone', 'status' => 'confirmed', 'first_name' => 'Ali', 'last_name' => 'B', 'email' => 'ali@example.com'];

        Livewire::test(CreateBooking::class)->fillForm($data)->call('create');
        $this->assertSame(1, Booking::query()->count(), 'Surréservation refusée aussi depuis l\'admin');

        Livewire::test(CreateBooking::class)->fillForm(array_merge($data, ['check_in' => $this->future(7), 'check_out' => $this->future(9)]))->call('create')->assertHasNoFormErrors();
        $this->assertSame(2, Booking::query()->count());
        $this->assertSame(BookingStatus::Confirmed, Booking::query()->latest('id')->first()->status);
    }

    public function test_menu_with_nested_sections_and_items(): void
    {
        Livewire::test(CreateMenu::class)
            ->fillForm([
                'meal_type' => 'dinner', 'name' => 'Dîner test', 'position' => 0, 'is_published' => true,
                'sections' => [['name' => 'Plats', 'items' => [['name' => 'Tajine', 'price_cents' => '120', 'is_available' => true, 'tags' => ['maison']]]]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $menu = Menu::query()->where('name', 'Dîner test')->firstOrFail();
        $item = $menu->sections()->firstOrFail()->items()->firstOrFail();
        $this->assertSame('Tajine', $item->name);
        $this->assertSame(12000, $item->price_cents);
    }

    public function test_settings_change_the_public_site(): void
    {
        $this->withoutVite();
        Livewire::test(SettingsPage::class)->fillForm(['riad_name' => 'Riad Al Fanous'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Riad Al Fanous', app(Settings::class)->string('riad_name'));
        $this->get('/')->assertSee('Riad Al Fanous');
    }
}
