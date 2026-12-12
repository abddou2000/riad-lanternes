<?php

namespace Tests\Functional;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Experience;
use App\Models\ExperienceBooking;
use App\Models\Payment;
use App\Models\Room;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\AssertsInvariants;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

/**
 * Sprint 19 — parcours clients complets, comme dans un navigateur (FR et EN), de l'accueil jusqu'au paiement.
 */
class GuestJourneysTest extends TestCase
{
    use AssertsInvariants, BuildsBookings, RefreshDatabase;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->seed();
        $this->room = Room::query()->where('is_published', true)->orderBy('id')->firstOrFail();
        $this->app['cache']->store()->flush();
    }

    private function follow(TestResponse $r): TestResponse
    {
        $r->assertRedirect();

        return $this->get($r->headers->get('Location'));
    }

    private function form(array $over = []): array
    {
        return array_merge([
            'idempotency_key' => (string) Str::uuid(), 'room' => $this->room->slug, 'check_in' => $this->future(30), 'nights' => 2,
            'adults' => 2, 'children' => 0, 'first_name' => 'Sara', 'last_name' => 'Alaoui', 'email' => 'sara@example.com',
            'phone' => '+212 6 61 00 00 00', 'country' => 'MA', 'accept' => '1',
        ], $over);
    }

    public function test_french_journey_from_home_to_printable_confirmation(): void
    {
        $this->get('/')->assertOk()->assertSee('lang="fr"', false)->assertSee('/chambres');
        $this->get('/chambres')->assertOk()->assertSee($this->room->name);
        $this->get('/chambres/'.$this->room->slug)->assertOk()->assertSee('/reserver');
        $this->get('/reserver?check_in='.$this->future(30).'&nights=2&adults=2')->assertOk()->assertSee($this->room->name);
        $this->get('/reserver/coordonnees?check_in='.$this->future(30).'&nights=2&adults=2&room='.$this->room->slug)->assertOk()->assertSee('Vos coordonnées');

        $show = $this->follow($this->post('/reserver', $this->form()));
        $b = Booking::query()->sole();
        $show->assertOk()->assertSee($b->reference)->assertSee('Sara')->assertDontSee('Request received');
        $this->assertSame('fr', $b->guest->locale);
        $this->assertSame(BookingStatus::Pending, $b->status);

        $this->get(lroute('booking.print', ['reference' => $b->reference, 't' => $b->public_token]))->assertOk()->assertSee($b->reference)->assertSee('window.print', false);
        $this->get(lroute('booking.print', ['reference' => $b->reference, 't' => 'faux']))->assertNotFound();
        $this->assertInvariants();
    }

    public function test_english_journey_stays_in_english_and_mails_in_english(): void
    {
        $this->get('/en')->assertOk()->assertSee('lang="en"', false)->assertSee('/en/rooms');
        $this->get('/en/rooms/'.$this->room->slug)->assertOk()->assertSee('/en/book');
        $this->get('/en/book?check_in='.$this->future(30).'&nights=2&adults=2')->assertOk()->assertDontSee('Vos coordonnées');

        $r = $this->post('/en/book', $this->form(['email' => 'john@example.com']));
        $this->assertStringContainsString('/en/booking/', $r->headers->get('Location'));
        $b = Booking::query()->sole();
        $this->follow($r)->assertOk()->assertSee($b->reference)->assertSee('2 nights')->assertDontSee('2 nuits');
        $this->assertSame('en', $b->guest->locale);

        $this->get('/en/booking/'.$b->reference.'/print?t='.$b->public_token)->assertOk()->assertSee('lang="en"', false);
    }

    public function test_english_errors_are_in_english(): void
    {
        $this->from('/en/book/details')->post('/en/book', $this->form(['email' => 'nope', 'accept' => null]))
            ->assertSessionHasErrors(['email', 'accept']);
        $errors = session('errors')->getBag('default')->all();
        $this->assertStringNotContainsString('Merci', implode(' ', $errors));
        $this->get('/en/book?check_in='.today()->subDay()->toDateString().'&nights=2&adults=2')->assertSessionHasErrors('check_in');
    }

    public function test_bad_inputs_never_create_anything(): void
    {
        foreach ([
            ['room' => 'inconnue'], ['nights' => 0], ['nights' => 999], ['adults' => 0], ['adults' => 40],
            ['check_in' => '2020-01-01'], ['check_in' => 'demain'], ['phone' => 'abc'], ['idempotency_key' => 'x'],
            ['website' => 'http://spam'], ['first_name' => str_repeat('a', 200)],
        ] as $bad) {
            $this->app['cache']->store()->flush();
            $this->flushSession();
            $r = $this->post('/reserver', $this->form($bad));
            $this->assertTrue(session()->has('errors') || session()->has('booking_error'), 'accepté à tort : '.json_encode($bad).' '.$r->status().' '.substr((string) $r->getContent(), 0, 300));
        }
        // plus de voyageurs que la chambre n'en accepte
        $this->post('/reserver', $this->form(['adults' => 16]))->assertRedirect();
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_full_room_sends_the_guest_back_to_free_rooms(): void
    {
        foreach ($this->room->units as $i => $_) {
            $this->book($this->room, $this->future(30), $this->future(32), ['email' => "x$i@example.com"]);
        }
        $back = $this->post('/reserver', $this->form());
        $back->assertSessionHas('booking_error');
        $this->assertStringContainsString('/reserver?', $back->headers->get('Location'));
        $this->assertSame($this->room->units->count(), Booking::query()->count());
    }

    public function test_more_than_six_submissions_per_minute_are_throttled(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/reserver', $this->form(['email' => 'bad']))->assertStatus(302);
        }
        $this->post('/reserver', $this->form())->assertStatus(429);
        $this->post('/en/book', $this->form())->assertStatus(429);
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_journey_with_online_deposit_until_confirmed(): void
    {
        config(['services.stripe' => ['secret' => 'sk_test_x', 'webhook_secret' => 'whsec_test']]);
        app(Settings::class)->set(['payment_provider' => 'stripe', 'deposit_percent' => 30]);
        Http::preventStrayRequests();
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_1'])]);

        $show = $this->follow($this->post('/reserver', $this->form()));
        $b = Booking::query()->sole();
        $pay = lroute('booking.pay', ['reference' => $b->reference, 't' => $b->public_token]);
        $show->assertSee($pay, false);

        $this->get($pay)->assertRedirect('https://checkout.stripe.com/c/pay/cs_1');
        $p = Payment::query()->sole();
        $this->assertSame((int) (ceil($b->total_cents * 0.30 / 100) * 100), $p->amount_cents);

        $payload = json_encode(['type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_1', 'client_reference_id' => $p->order_id, 'payment_status' => 'paid', 'amount_total' => $p->amount_cents]]]);
        $t = time();
        $this->call('POST', '/paiement/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$payload, 'whsec_test'), 'CONTENT_TYPE' => 'application/json'], $payload)->assertOk();

        $this->assertSame(BookingStatus::Confirmed, $b->fresh()->status);
        $this->get(route('booking.show', ['reference' => $b->reference, 't' => $b->public_token]))->assertOk()->assertDontSee($pay, false);
        $this->get($pay)->assertRedirect(); // déjà payé : pas de second paiement
        $this->assertSame(1, Payment::query()->count());
        $this->assertInvariants();
    }

    public function test_experience_journey_in_both_languages(): void
    {
        $x = Experience::query()->where('is_bookable_alone', true)->where('is_published', true)->orderBy('id')->firstOrFail();
        $this->get('/experiences/'.$x->slug)->assertOk()->assertSee('name="people"', false);
        $data = ['idempotency_key' => (string) Str::uuid(), 'date' => $this->future(12), 'people' => 2, 'first_name' => 'Léa', 'last_name' => 'B',
            'email' => 'lea@example.com', 'phone' => '+33600000000', 'accept' => '1'];

        $this->follow($this->post('/experiences/'.$x->slug, $data))->assertOk()->assertSee(ExperienceBooking::query()->sole()->reference);
        $this->post('/experiences/'.$x->slug, $data)->assertRedirect(); // double clic
        $this->assertSame(1, ExperienceBooking::query()->count());

        $en = $this->post('/en/experiences/'.$x->slug, array_merge($data, ['idempotency_key' => (string) Str::uuid()]));
        $this->assertStringContainsString('/en/experience-booking/', $en->headers->get('Location'));
        $this->follow($en)->assertOk()->assertSee('lang="en"', false);
    }

    public function test_every_public_page_answers_in_both_languages(): void
    {
        $paths = ['/', '/chambres', '/table', '/experiences', '/explorer', '/infos', '/mentions-legales', '/confidentialite', '/reserver',
            '/en', '/en/rooms', '/en/dining', '/en/experiences', '/en/explore', '/en/info', '/en/legal-notice', '/en/privacy', '/en/book',
            '/sitemap.xml', '/robots.txt'];
        foreach (Room::query()->where('is_published', true)->pluck('slug') as $s) {
            $paths[] = "/chambres/$s";
            $paths[] = "/en/rooms/$s";
        }
        foreach (Experience::query()->where('is_published', true)->pluck('slug') as $s) {
            $paths[] = "/experiences/$s";
            $paths[] = "/en/experiences/$s";
        }
        foreach ($paths as $p) {
            $this->get($p)->assertOk();
        }
        $this->get('/chambres/nexiste-pas')->assertNotFound();
        $this->get('/en/rooms/nexiste-pas')->assertNotFound();
        $this->get('/reservation/RZZZZZZ')->assertNotFound();
    }
}
