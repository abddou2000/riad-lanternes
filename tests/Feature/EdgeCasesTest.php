<?php

namespace Tests\Feature;

use App\Actions\Billing\IssueInvoice;
use App\Actions\Booking\CreateBooking;
use App\Actions\Calendar\SyncIcalFeed;
use App\Actions\Experiences\BookExperience;
use App\Actions\Payments\CompletePayment;
use App\Actions\Rooms\BlockRoomUnit;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingRequest;
use App\Domain\Payments\PaymentException;
use App\Domain\Payments\StripeGateway;
use App\Enums\BookingStatus;
use App\Enums\UnitStatus;
use App\Models\Booking;
use App\Models\BookingRoom;
use App\Models\Experience;
use App\Models\Guest;
use App\Models\IcalFeed;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomUnit;
use App\Notifications\BookingUpdated;
use App\Notifications\ExperienceBookingNotice;
use App\Notifications\IcalConflict;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\AssertsInvariants;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

/**
 * Cas limites et chemins d'erreur : chaque refus doit être clair, sans écriture partielle en base.
 */
class EdgeCasesTest extends TestCase
{
    use AssertsInvariants, BuildsBookings, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->seed();
    }

    private function room(): Room
    {
        return Room::query()->orderBy('id')->firstOrFail();
    }

    private function request(array $o = []): BookingRequest
    {
        return new BookingRequest(
            period: new StayPeriod($this->future(10), $this->future(12)),
            adults: $o['adults'] ?? 2, children: 0, roomIds: $o['roomIds'] ?? [$this->room()->id],
            guest: ['first_name' => 'Léa', 'last_name' => 'Roy', 'email' => 'lea@example.com'],
            extras: $o['extras'] ?? [],
        );
    }

    // ---------- Moteur de réservation ----------

    public function test_booking_engine_refuses_incomplete_requests_without_writing_anything(): void
    {
        $cases = [
            [['roomIds' => []], 'Choisissez au moins une chambre.'],
            [['adults' => 0], 'Au moins un adulte est requis.'],
            [['extras' => [['experience_id' => 999999, 'quantity' => 1]]], 'Cette option n\'est plus proposée.'],
        ];
        foreach ($cases as [$o, $msg]) {
            try {
                app(CreateBooking::class)->handle($this->request($o));
                $this->fail('refus attendu : '.$msg);
            } catch (BookingException $e) {
                $this->assertSame($msg, $e->getMessage());
            }
        }
        $this->assertSame(0, Booking::query()->count());
        $this->assertSame(0, Guest::query()->count());
        $this->assertInvariants();
    }

    public function test_unpublished_extra_is_refused(): void
    {
        $x = Experience::query()->where('is_bookable_as_extra', true)->firstOrFail();
        $x->update(['is_published' => false]);
        $this->expectExceptionMessage('Cette option n\'est plus proposée.');
        app(CreateBooking::class)->handle($this->request(['extras' => [['experience_id' => $x->id, 'quantity' => 1]]]));
    }

    public function test_invoice_contains_one_line_per_room_and_per_extra(): void
    {
        $x = Experience::query()->where('is_bookable_as_extra', true)->where('price_unit', 'per_person')->firstOrFail();
        $b = $this->book($this->room(), $this->future(10), $this->future(12), ['status' => BookingStatus::Confirmed, 'extras' => [['experience_id' => $x->id, 'quantity' => 2]]]);
        $inv = app(IssueInvoice::class)->handle($b);
        $this->assertCount(2, $inv->lines);
        $this->assertSame($b->fresh()->total_cents, array_sum(array_column($inv->lines, 'total_cents')));
        $this->assertSame($inv->id, app(IssueInvoice::class)->handle($b)->id, 'deuxième clic = même facture');
    }

    // ---------- Paiement ----------

    public function test_unknown_payment_order_is_refused(): void
    {
        $this->expectException(PaymentException::class);
        app(CompletePayment::class)->handle('LNT-INCONNU', true, 1000, null, []);
    }

    public function test_stripe_outage_marks_payment_failed_and_tells_the_guest(): void
    {
        config(['services.stripe' => ['secret' => 'sk_test_x', 'webhook_secret' => 'whsec_test']]);
        app(Settings::class)->set(['payment_provider' => 'stripe', 'deposit_percent' => 30]);
        Http::fake(['api.stripe.com/*' => Http::response(['error' => ['message' => 'down']], 500)]);
        $b = $this->book($this->room(), $this->future(10), $this->future(12));

        $this->get(route('booking.pay', ['reference' => $b->reference, 't' => $b->public_token]))
            ->assertRedirect()->assertSessionHas('payment_error', 'Le paiement en ligne est momentanément indisponible.');
        $this->assertSame('failed', Payment::query()->firstOrFail()->status);
        $this->assertSame(BookingStatus::Pending, $b->fresh()->status);

        $this->get(route('booking.show', ['reference' => $b->reference, 't' => $b->public_token]))->assertOk();
        $this->withSession(['payment_error' => 'Le paiement en ligne est momentanément indisponible.'])
            ->get(route('booking.show', ['reference' => $b->reference, 't' => $b->public_token]))->assertSee('momentanément indisponible');
    }

    public function test_stripe_webhook_ignores_other_events_and_refuses_unknown_orders(): void
    {
        config(['services.stripe' => ['secret' => 'sk_test_x', 'webhook_secret' => 'whsec_test']]);
        $send = function (array $event) {
            $payload = json_encode($event);
            $t = time();

            return $this->call('POST', '/paiement/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$payload, 'whsec_test'), 'CONTENT_TYPE' => 'application/json'], $payload);
        };
        $send(['type' => 'customer.created', 'data' => ['object' => []]])->assertOk()->assertSee('ignored');
        $send(['type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_1', 'client_reference_id' => 'LNT-INCONNU', 'payment_status' => 'paid', 'amount_total' => 100]]])
            ->assertOk()->assertSee('refused');
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_stripe_gateway_rejects_incomplete_answers(): void
    {
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_1'])]); // pas d'url
        $b = $this->book($this->room(), $this->future(10), $this->future(12));
        $p = $b->payments()->forceCreate(['booking_id' => $b->id, 'provider' => 'stripe', 'order_id' => $b->reference.'-X', 'amount_cents' => 1000, 'currency' => 'MAD', 'status' => 'pending']);
        $this->expectExceptionMessage('Le paiement en ligne est momentanément indisponible.');
        (new StripeGateway('sk_x', 'whsec_x'))->createCheckout($p, 'Acompte', 'a@b.c', 'https://ok', 'https://ko', 'fr');
    }

    // ---------- Parcours de réservation (site) ----------

    public function test_search_puts_the_chosen_room_first(): void
    {
        $last = Room::query()->published()->orderByDesc('position')->firstOrFail();
        $html = $this->get(route('booking.search', ['check_in' => $this->future(30), 'nights' => 2, 'adults' => 1, 'room' => $last->slug]))->assertOk()->getContent();
        $first = strpos($html, 'room='.$last->slug);
        foreach (Room::query()->published()->whereKeyNot($last->id)->pluck('slug') as $slug) {
            $pos = strpos($html, 'room='.$slug);
            $this->assertTrue($pos === false || $first < $pos, "$last->slug avant $slug");
        }
    }

    public function test_details_page_sends_back_to_search_when_room_unknown_or_taken(): void
    {
        $room = $this->room();
        $q = ['check_in' => $this->future(30), 'nights' => 2, 'adults' => 1];
        $this->get(route('booking.details', $q + ['room' => 'inexistante']))->assertRedirect(route('booking.search', $q + ['room' => 'inexistante']));

        $this->book($room, $this->future(30), $this->future(32));
        $this->get(route('booking.details', $q + ['room' => $room->slug]))
            ->assertRedirect()->assertSessionHas('booking_error');
        $this->followingRedirects()->get(route('booking.details', $q + ['room' => $room->slug]))->assertSee('plus disponible');
    }

    // ---------- Calendriers externes ----------

    public function test_ical_unknown_host_and_huge_calendar_are_errors_not_crashes(): void
    {
        $unit = RoomUnit::query()->firstOrFail();
        $feed = IcalFeed::query()->create(['room_unit_id' => $unit->id, 'name' => 'Booking', 'url' => 'https://admin.booking.com/x.ics', 'is_active' => true]);

        $this->app->instance('ical.resolver', fn (string $h) => []);
        app(SyncIcalFeed::class)->handle($feed);
        $this->assertSame(['error', 'Adresse introuvable.'], [$feed->fresh()->last_status, $feed->fresh()->last_error]);

        $this->app->instance('ical.resolver', fn (string $h) => ['54.0.0.1']);
        Http::fake(['*' => Http::response(str_repeat('A', SyncIcalFeed::MAX_BYTES + 1))]);
        app(SyncIcalFeed::class)->handle($feed);
        $this->assertSame(['error', 'Calendrier trop volumineux.'], [$feed->fresh()->last_status, $feed->fresh()->last_error]);
        $this->assertSame(0, $feed->blocks()->count());
    }

    // ---------- E-mails ----------

    public function test_ical_conflict_mail_lists_the_periods(): void
    {
        $unit = RoomUnit::query()->with('room')->firstOrFail();
        $feed = IcalFeed::query()->create(['room_unit_id' => $unit->id, 'name' => 'Airbnb', 'url' => 'https://www.airbnb.com/x.ics', 'is_active' => true]);
        $mail = (new IcalConflict($feed, ['12/01/2027 → 14/01/2027']))->toMail(new \stdClass);
        $this->assertStringContainsString('Airbnb', $mail->subject);
        $this->assertStringContainsString($unit->room->name, $mail->subject);
        $this->assertContains('12/01/2027 → 14/01/2027', $mail->introLines);
        $this->assertSame(url('/admin/planning'), $mail->actionUrl);
    }

    public function test_experience_confirmed_mail(): void
    {
        $x = Experience::query()->where('is_bookable_alone', true)->firstOrFail();
        $eb = app(BookExperience::class)->handle($x, CarbonImmutable::today()->addDays(9), 2,
            ['first_name' => 'Ana', 'last_name' => 'Lopez', 'email' => 'ana@example.com', 'phone' => '+212600000001'], (string) Str::uuid());
        $mail = (new ExperienceBookingNotice($eb, 'confirmed'))->toMail($eb->guest);
        $this->assertStringContainsString('confirmé', $mail->subject);
        $this->assertStringContainsString($eb->total()->format(), implode(' ', $mail->introLines));
        $this->assertNotNull($mail->actionUrl);
    }

    public function test_booking_mail_is_skipped_when_the_guest_has_no_email(): void
    {
        $b = $this->book($this->room(), $this->future(10), $this->future(12));
        $b->guest->forceFill(['email' => ''])->save();
        Notification::fake();
        BookingUpdated::dispatchFor($b->fresh(), 'confirmed');
        Notification::assertNothingSent();
    }

    public function test_unit_taken_by_another_guest_at_the_last_moment_falls_back_to_the_next_free_unit(): void
    {
        $room = $this->room();
        $room->units()->create(['code' => 'B', 'status' => UnitStatus::Active]);
        $first = null;
        // simule un autre client qui prend l'unité choisie juste avant l'écriture des nuits
        BookingRoom::creating(function (BookingRoom $line) use (&$first) {
            if ($first === null) {
                $first = $line->room_unit_id;
                app(BlockRoomUnit::class)->handle(RoomUnit::query()->findOrFail($first), new StayPeriod($this->future(10), $this->future(12)), 'Autre client');
            }
        });
        $b = $this->book($room, $this->future(10), $this->future(12));
        $this->assertNotNull($first);
        $this->assertNotSame($first, $b->rooms()->value('room_unit_id'), 'placé sur l\'autre unité');
        $this->assertSame(1, $b->rooms()->count());
        $this->assertInvariants();
    }

    public function test_invalid_stay_message_is_translated_for_english_guests(): void
    {
        app()->setLocale('en');
        try {
            new StayPeriod($this->future(5), $this->future(3));
            $this->fail('séjour refusé attendu');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame(__('La date de départ doit être après la date d\'arrivée.'), $e->getMessage());
            $this->assertStringNotContainsString('départ', $e->getMessage());
        }
    }

    public function test_language_switch_falls_back_to_home_when_the_page_has_no_translation(): void
    {
        Route::middleware('web')->get('/en/only-english', fn () => switch_locale_url('fr'))->name('en.only-english');
        $this->get('/en/only-english')->assertOk()->assertSee(url('/'));
    }
}
