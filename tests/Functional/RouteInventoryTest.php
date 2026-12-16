<?php

namespace Tests\Functional;

use App\Actions\Billing\IssueInvoice;
use App\Actions\Experiences\BookExperience;
use App\Enums\BookingStatus;
use App\Models\Experience;
use App\Models\IcalFeed;
use App\Models\Room;
use App\Models\RoomUnit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

/**
 * Inventaire : chaque adresse de l'application est appelée ici avec de vraies données.
 * Une nouvelle route sans test fait échouer ce fichier (rien ne peut être oublié).
 */
class RouteInventoryTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    /** Routes POST : testées en détail dans les fichiers indiqués. */
    private const POST_ROUTES = [
        'booking.store' => 'tests/Functional/GuestJourneysTest.php', 'en.booking.store' => 'tests/Feature/EnglishSiteTest.php',
        'experiences.book' => 'tests/Feature/ExperienceBookingTest.php', 'en.experiences.book' => 'tests/Feature/ExperienceBookingTest.php',
        'payments.cmi.callback' => 'tests/Feature/OnlinePaymentTest.php', 'payments.stripe.webhook' => 'tests/Feature/OnlinePaymentTest.php',
    ];

    public function test_every_route_answers_correctly_with_real_data_and_none_is_forgotten(): void
    {
        Notification::fake();
        $this->withoutVite();
        $this->seed();
        $room = Room::query()->published()->firstOrFail();
        $x = Experience::query()->published()->where('is_bookable_alone', true)->firstOrFail();
        $b = $this->book($room, $this->future(10), $this->future(12), ['status' => BookingStatus::Confirmed]);
        $inv = app(IssueInvoice::class)->handle($b);
        $eb = app(BookExperience::class)->handle($x, CarbonImmutable::today()->addDays(5), 1,
            ['first_name' => 'Ana', 'last_name' => 'Lopez', 'email' => 'ana@example.com', 'phone' => '+212600000001'], (string) Str::uuid());
        $unit = RoomUnit::query()->firstOrFail();
        $feed = IcalFeed::query()->create(['room_unit_id' => $unit->id, 'name' => 'Airbnb', 'url' => 'https://www.airbnb.com/x.ics', 'is_active' => true]);
        $search = ['check_in' => $this->future(40), 'nights' => 2, 'adults' => 2];

        // nom de route => [paramètres, statut attendu sans connexion, texte attendu]
        $plan = [];
        foreach (['', 'en.'] as $p) {
            $plan += [
                $p.'home' => [[], 200, $room->name], $p.'rooms.index' => [[], 200, $room->name],
                $p.'rooms.show' => [['room' => $room->slug], 200, $room->name],
                $p.'experiences.index' => [[], 200, null], $p.'experiences.show' => [['experience' => $x->slug], 200, null],
                $p.'explore' => [[], 200, null], $p.'gallery' => [[], 200, 'data-gal'], $p.'table' => [[], 200, null], $p.'infos' => [[], 200, null],
                $p.'legal' => [[], 200, null], $p.'privacy' => [[], 200, null],
                $p.'booking.search' => [$search, 200, $room->name],
                $p.'booking.details' => [$search + ['room' => $room->slug], 200, $room->name],
                $p.'booking.show' => [['reference' => $b->reference, 't' => $b->public_token], 200, $b->reference],
                $p.'booking.print' => [['reference' => $b->reference, 't' => $b->public_token], 200, $b->reference],
                $p.'booking.pay' => [['reference' => $b->reference, 't' => $b->public_token], 302, null], // paiement en ligne désactivé → retour à la fiche
                $p.'experience-booking.show' => [['reference' => $eb->reference, 't' => $eb->public_token], 200, $eb->reference],
            ];
        }
        $plan += [
            'robots' => [[], 200, 'Disallow'], 'sitemap' => [[], 200, '<urlset'],
            'ical.unit' => [['token' => $unit->fresh()->makeVisible('ical_token')->ical_token], 200, 'BEGIN:VCALENDAR'],
            'ical.feed' => [['token' => $feed->fresh()->makeVisible('export_token')->export_token], 200, 'BEGIN:VCALENDAR'],
            'invoice.print' => [['invoice' => $inv->id], 302, null], // réservé à l'équipe
        ];

        foreach ($plan as $name => [$params, $status, $text]) {
            $res = $this->get(route($name, $params));
            $res->assertStatus($status);
            if ($text !== null) {
                $res->assertSee($text, false);
            }
        }

        // pages à jeton : faux jeton = 404, pas d'indice
        foreach (['booking.show', 'booking.print', 'booking.pay'] as $name) {
            $this->get(route($name, ['reference' => $b->reference, 't' => 'faux']))->assertNotFound();
        }
        $this->get(route('experience-booking.show', ['reference' => $eb->reference, 't' => 'faux']))->assertNotFound();
        $this->get('/ical/unite/'.str_repeat('a', 40).'.ics')->assertNotFound();

        // facture : visible par l'équipe connectée
        $this->actingAs(User::factory()->create(['role' => 'reception']))->get(route('invoice.print', $inv))->assertOk()->assertSee($inv->number);
        auth()->logout();

        // inventaire complet : aucune route de l'application sans test
        $missing = [];
        foreach (Route::getRoutes() as $r) {
            $name = $r->getName();
            $action = $r->getActionName();
            if ($name === null || ! str_starts_with($action, 'App\\') || str_starts_with($action, 'App\\Filament')) {
                continue;
            }
            $tested = in_array('POST', $r->methods(), true) ? isset(self::POST_ROUTES[$name]) : isset($plan[$name]);
            if (! $tested) {
                $missing[] = $name;
            }
        }
        $this->assertSame([], $missing, 'routes sans test');
        foreach (array_unique(self::POST_ROUTES) as $file) {
            $this->assertFileExists(base_path($file));
        }
    }

    public function test_unknown_page_is_a_branded_404_in_the_right_language(): void
    {
        $this->withoutVite();
        $this->seed();
        $this->get('/page-qui-n-existe-pas')->assertNotFound()->assertSee('Page introuvable')->assertSee('lang="fr"', false)
            ->assertSee(route('home'), false)->assertSee(url('/en'), false);
        $this->get('/en/page-that-does-not-exist')->assertNotFound()->assertSee('Page not found')->assertSee('lang="en"', false)->assertSee(url('/en'), false);
        $this->get('/chambres/chambre-inconnue')->assertNotFound()->assertSee('Page introuvable');
        $this->get('/en/rooms/unknown-room')->assertNotFound()->assertSee('Page not found');
    }

    public function test_every_error_page_is_branded_and_500_works_without_database(): void
    {
        $this->withoutVite();
        $this->seed();
        foreach ([403 => 'Accès refusé', 419 => 'Page expirée', 429 => 'Trop de demandes'] as $code => $title) {
            Route::get('/_erreur/'.$code, fn () => abort($code));
            $this->get('/_erreur/'.$code)->assertStatus($code)->assertSee($title)->assertSee('Retour à l\'accueil');
        }
        foreach ([500 => 'Erreur momentanée', 503 => 'Maintenance en cours'] as $code => $title) {
            $html = view('errors.'.$code)->render(); // aucun accès base / réglages : rend même si MySQL est en panne
            $this->assertStringContainsString($title, $html);
        }
    }
}
