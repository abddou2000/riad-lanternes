<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Experience;
use App\Models\Room;
use App\Models\RoomNight;
use App\Notifications\BookingReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->room = Room::factory()->withUnits(1)->create(['slug' => 'zitoun', 'name' => 'Zitoun', 'base_price_cents' => 140000]);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'idempotency_key' => (string) Str::uuid(), 'room' => 'zitoun', 'check_in' => $this->future(20), 'nights' => 3,
            'adults' => 2, 'children' => 0, 'first_name' => 'Claire', 'last_name' => 'Martin', 'email' => 'claire@example.com',
            'phone' => '+33 6 12 34 56 78', 'country' => 'FR', 'accept' => '1',
        ], $over);
    }

    public function test_search_shows_server_side_price(): void
    {
        $this->get('/reserver?check_in='.$this->future(20).'&nights=3&adults=2')->assertOk()->assertSee('Zitoun')->assertSee("4\u{202F}200 MAD");
    }

    public function test_search_hides_full_rooms(): void
    {
        $this->book($this->room, $this->future(20), $this->future(23));
        $this->get('/reserver?check_in='.$this->future(21).'&nights=1&adults=2')->assertOk()->assertSee('complet');
    }

    public function test_past_date_is_rejected_in_french(): void
    {
        $this->get('/reserver?check_in='.today()->subDay()->toDateString().'&nights=2&adults=2')->assertSessionHasErrors('check_in');
    }

    public function test_full_booking_flow(): void
    {
        $this->get('/reserver/coordonnees?check_in='.$this->future(20).'&nights=3&adults=2&room=zitoun')->assertOk()->assertSee('Vos coordonnées');

        $hammam = Experience::factory()->create(['price_cents' => 45000]);
        $res = $this->post('/reserver', $this->payload(['extras' => [$hammam->id => ['on' => '1', 'qty' => 2]]]));

        $booking = Booking::query()->firstOrFail();
        $res->assertRedirect(route('booking.show', ['reference' => $booking->reference, 't' => $booking->public_token]));
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame(420000 + 90000, $booking->total_cents);
        $this->assertSame(3, RoomNight::query()->count());
        Notification::assertSentOnDemandTimes(BookingReceived::class, 2);

        $this->get(route('booking.show', ['reference' => $booking->reference, 't' => $booking->public_token]))->assertOk()->assertSee($booking->reference);
        $this->get(route('booking.show', ['reference' => $booking->reference, 't' => 'mauvais']))->assertNotFound();
    }

    public function test_double_submit_creates_one_booking(): void
    {
        $p = $this->payload();
        $this->post('/reserver', $p)->assertRedirect();
        $this->post('/reserver', $p)->assertRedirect();
        $this->assertSame(1, Booking::query()->count());
        Notification::assertSentOnDemandTimes(BookingReceived::class, 2);
    }

    public function test_taken_room_redirects_with_alternatives(): void
    {
        $this->book($this->room, $this->future(20), $this->future(23));
        $this->post('/reserver', $this->payload())->assertRedirect()->assertSessionHas('booking_error');
        $this->assertSame(1, Booking::query()->count());
    }

    public function test_validation_and_honeypot(): void
    {
        $this->post('/reserver', $this->payload(['email' => 'pas-un-email', 'accept' => null]))->assertSessionHasErrors(['email', 'accept']);
        $this->post('/reserver', $this->payload(['website' => 'http://spam']))->assertSessionHasErrors('website');
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_price_cannot_be_forged_from_the_browser(): void
    {
        $this->post('/reserver', $this->payload(['total_cents' => 1, 'price' => 1]))->assertRedirect();
        $this->assertSame(420000, Booking::query()->firstOrFail()->total_cents);
    }
}
