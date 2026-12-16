<?php

namespace Tests\Functional;

use App\Actions\Billing\IssueInvoice;
use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use App\Filament\Resources\Guests\GuestResource;
use App\Filament\Resources\IcalFeeds\IcalFeedResource;
use App\Filament\Resources\IcalFeeds\Pages\ListIcalFeeds;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Experience;
use App\Models\IcalFeed;
use App\Models\Invoice;
use App\Models\Menu;
use App\Models\Room;
use App\Models\RoomUnit;
use App\Models\User;
use App\Notifications\BookingUpdated;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\AssertsInvariants;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

/**
 * Sprint 20 — matrice des droits (admin / réception / compte désactivé / visiteur) et parcours réception complet.
 */
class ReceptionAndRightsTest extends TestCase
{
    use AssertsInvariants, BuildsBookings, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->seed();
    }

    /** @return array<string, bool> url => la réception y a accès */
    private function matrix(): array
    {
        $room = Room::query()->firstOrFail();
        $b = $this->book($room, $this->future(10), $this->future(12));
        $b->forceFill(['status' => BookingStatus::Confirmed])->save();
        $inv = app(IssueInvoice::class)->handle($b);

        return [
            '/admin' => true, '/admin/planning' => true,
            '/admin/bookings' => true, '/admin/bookings/create' => true, "/admin/bookings/{$b->id}" => true,
            '/admin/guests' => true, '/admin/room-blocks' => true, '/admin/room-blocks/create' => true,
            '/admin/calendriers' => true, '/admin/experience-bookings' => true, "/admin/factures/{$inv->id}" => true,
            '/admin/rooms' => false, '/admin/rooms/create' => false, "/admin/rooms/{$room->slug}/edit" => false,
            '/admin/experiences' => false, '/admin/experiences/create' => false, '/admin/experiences/'.Experience::query()->value('slug').'/edit' => false,
            '/admin/menus' => false, '/admin/menus/create' => false, '/admin/menus/'.Menu::query()->value('id').'/edit' => false,
            '/admin/places' => false, '/admin/reviews' => false, '/admin/faqs' => false,
            '/admin/gallery-photos' => false, '/admin/gallery-photos/create' => false,
            '/admin/users' => false, '/admin/journal' => false, '/admin/reglages' => false,
        ];
    }

    public function test_every_admin_screen_is_in_the_matrix(): void
    {
        $known = array_map(fn ($u) => explode('/', trim($u, '/'))[1] ?? '', array_keys($this->matrix()));
        foreach (Filament::getPanel('admin')->getResources() as $res) {
            $this->assertContains($res::getSlug(), $known, "écran $res absent de la matrice des droits");
        }
        foreach (Filament::getPanel('admin')->getPages() as $page) {
            $this->assertContains($page::getSlug() ?: '', array_merge($known, ['', 'dashboard']), "page $page absente de la matrice");
        }
    }

    public function test_rights_matrix_for_each_profile(): void
    {
        $m = $this->matrix();
        $admin = User::factory()->admin()->create();
        $reception = User::factory()->create(['role' => 'reception']);
        $off = User::factory()->admin()->create(['is_active' => false]);

        foreach ($m as $url => $receptionAllowed) {
            $this->actingAs($admin)->get($url)->assertOk();
            $r = $this->actingAs($reception)->get($url);
            $receptionAllowed ? $r->assertOk() : $r->assertForbidden();
            $this->actingAs($off)->get($url)->assertForbidden();
        }
        auth()->logout();
        foreach (array_keys($m) as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_reception_full_day_on_one_booking(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        $b = $this->book($room, $this->future(10), $this->future(12));
        $reception = User::factory()->create(['role' => 'reception']);
        $this->actingAs($reception);
        $page = fn () => Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()]);

        $page()->assertActionHidden('invoiceIssue')->callAction('to_confirmed');
        $this->assertSame(BookingStatus::Confirmed, $b->fresh()->status);

        $page()->callAction('dates', data: ['check_in' => $this->future(11), 'check_out' => $this->future(14)])->assertHasNoActionErrors();
        $this->assertSame($this->future(14), $b->fresh()->check_out->toDateString());

        $page()->callAction('notes', data: ['notes_internal' => 'Arrivée tardive'])->assertHasNoActionErrors();
        $page()->callAction('invoiceIssue')->assertActionVisible('invoiceShow')->assertActionHidden('invoiceIssue');
        $this->assertSame(1, Invoice::query()->count());

        $page()->callAction('to_checked_in');
        $page()->callAction('to_completed');
        $this->assertSame(BookingStatus::Completed, $b->fresh()->status);
        $page()->assertActionHidden('to_confirmed')->assertActionHidden('dates');

        $h = BookingStatusHistory::query()->where('booking_id', $b->id)->get();
        $this->assertTrue($h->every(fn ($row) => $row->user_id === null || $row->user_id === $reception->id));
        $this->assertSame('Arrivée tardive', $b->fresh()->notes_internal);
        Notification::assertSentOnDemand(BookingUpdated::class);
        $this->assertInvariants();
    }

    public function test_reception_cannot_delete_and_cannot_skip_statuses(): void
    {
        $room = Room::query()->firstOrFail();
        $b = $this->book($room, $this->future(10), $this->future(12));
        $this->actingAs(User::factory()->create(['role' => 'reception']));

        Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])
            ->assertActionHidden('to_completed')->assertActionHidden('to_checked_in');
        $this->assertFalse(GuestResource::canDelete($b->guest));
        $this->assertFalse(BookingResource::canDelete($b));
        $this->assertFalse(GuestResource::canDeleteAny());
        $this->assertSame(BookingStatus::Pending, $b->fresh()->status);
        $this->assertSame(1, Booking::query()->count());
    }

    public function test_reception_cannot_delete_an_external_calendar_but_the_admin_can(): void
    {
        $feed = IcalFeed::query()->create(['room_unit_id' => RoomUnit::query()->value('id'), 'name' => 'Airbnb', 'url' => 'https://www.airbnb.com/calendar/ical/1.ics', 'is_active' => true]);

        $this->actingAs(User::factory()->create(['role' => 'reception']));
        $this->assertFalse(IcalFeedResource::canDelete($feed));
        $this->assertFalse(ExperienceBookingResource::canDeleteAny());
        Livewire::test(ListIcalFeeds::class)->assertTableActionHidden('remove', $feed)->assertTableActionVisible('sync', $feed);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->assertTrue(IcalFeedResource::canDelete($feed));
        Livewire::test(ListIcalFeeds::class)->assertTableActionVisible('remove', $feed);
    }
}
