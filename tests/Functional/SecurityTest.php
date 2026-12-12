<?php

namespace Tests\Functional;

use App\Enums\BookingStatus;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Models\Booking;
use App\Models\Experience;
use App\Models\Faq;
use App\Models\Room;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

/**
 * Sprint 23 — sécurité : accès par lien secret, XSS, champs forcés, CSRF, en-têtes, fichiers envoyés, entrées hostiles.
 */
class SecurityTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    private const XSS = '<script>alert("x")</script><img src=x onerror=alert(1)>';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $this->seed();
        $this->app['cache']->store()->flush();
    }

    private function form(array $over = []): array
    {
        return array_merge([
            'idempotency_key' => (string) Str::uuid(), 'room' => Room::query()->value('slug'), 'check_in' => $this->future(40), 'nights' => 2,
            'adults' => 2, 'children' => 0, 'first_name' => 'Nora', 'last_name' => 'K', 'email' => 'nora@example.com', 'phone' => '+212600000000', 'accept' => '1',
        ], $over);
    }

    public function test_private_pages_need_their_own_secret_link(): void
    {
        $room = Room::query()->firstOrFail();
        $a = $this->book($room, $this->future(10), $this->future(12));
        $b = $this->book($room, $this->future(20), $this->future(22), ['email' => 'other@example.com']);
        foreach (['booking.show', 'booking.print', 'booking.pay', 'en.booking.show', 'en.booking.print'] as $name) {
            $this->get(route($name, ['reference' => $a->reference]))->assertNotFound();
            $this->get(route($name, ['reference' => $a->reference, 't' => $b->public_token]))->assertNotFound();
            $this->get(route($name, ['reference' => $a->reference, 't' => ['x']]))->assertNotFound();
        }
        $this->get('/ical/unite/'.str_repeat('a', 40).'.ics')->assertNotFound();
        $this->get('/ical/unite/'.$room->units()->first()->ical_token.'.ics')->assertOk()->assertDontSee($a->guest->last_name);
        $this->assertArrayNotHasKey('public_token', $a->toArray());
        $this->assertArrayNotHasKey('ical_token', $room->units()->first()->toArray());
    }

    public function test_hostile_text_is_always_escaped(): void
    {
        $this->post('/reserver', $this->form(['first_name' => self::XSS, 'notes' => self::XSS]))->assertRedirect();
        $b = Booking::query()->sole();
        Faq::query()->create(['question' => 'Q '.self::XSS, 'answer' => self::XSS, 'position' => 0, 'is_published' => true]);
        app(Settings::class)->set(['hero_title' => 'Titre '.self::XSS]);
        $admin = User::factory()->admin()->create();

        $pages = [
            route('booking.show', ['reference' => $b->reference, 't' => $b->public_token]),
            route('booking.print', ['reference' => $b->reference, 't' => $b->public_token]),
            '/infos', '/en/info', '/',
        ];
        foreach ($pages as $p) {
            $this->get($p)->assertOk()->assertDontSee('<script>alert("x")', false)->assertDontSee('<img src=x', false);
        }
        $this->actingAs($admin)->get("/admin/bookings/{$b->id}")->assertOk()->assertDontSee('<script>alert("x")', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_the_browser_cannot_force_prices_statuses_or_sources(): void
    {
        $this->post('/reserver', $this->form([
            'status' => 'confirmed', 'total_cents' => 1, 'source' => 'admin', 'public_token' => 'chosen', 'deposit_cents' => 0, 'id' => 999,
        ]))->assertRedirect();
        $b = Booking::query()->sole();
        $this->assertSame(BookingStatus::Pending, $b->status);
        $this->assertGreaterThan(1000, $b->total_cents);
        $this->assertNotSame('chosen', $b->public_token);
        $this->assertNotSame(999, $b->id);
        $this->assertSame('website', $b->source->value);
    }

    public function test_csrf_protects_every_form_except_signed_bank_callbacks(): void
    {
        $this->get('/reserver/coordonnees?check_in='.$this->future(40).'&nights=2&adults=2&room='.Room::query()->value('slug'))->assertSee('name="_token"', false);
        $x = Experience::query()->where('is_bookable_alone', true)->where('is_published', true)->firstOrFail();
        $this->get('/experiences/'.$x->slug)->assertSee('name="_token"', false);

        $this->assertEqualsCanonicalizing(['paiement/cmi/callback', 'paiement/stripe/webhook'], (fn () => static::$neverVerify)->call(app(PreventRequestForgery::class)));
        // les deux exceptions refusent tout appel non signé
        $this->post('/paiement/cmi/callback', ['oid' => 'X', 'HASH' => 'faux'])->assertSee('FAILURE', false)->assertDontSee('ACTION=POSTAUTH');
        $this->call('POST', '/paiement/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{}')->assertStatus(400);
    }

    public function test_security_headers_and_private_caching(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')->assertHeaderMissing('Strict-Transport-Security');
        $b = $this->book(Room::query()->firstOrFail(), $this->future(10), $this->future(12));
        $r = $this->get(route('booking.show', ['reference' => $b->reference, 't' => $b->public_token]));
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $this->assertStringContainsString('noindex', (string) $r->headers->get('X-Robots-Tag'));
        $this->get('/robots.txt')->assertSee('Disallow: /');

        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
        $this->app['env'] = 'production';
        $this->get('/robots.txt')->assertSee('Disallow: /admin')->assertSee('Sitemap:');
    }

    public function test_only_real_images_can_be_uploaded(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $room = Room::query()->firstOrFail();
        Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->fillForm(['new_photos' => [UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]);')]])
            ->call('save')->assertHasFormErrors(['new_photos']);
        Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->fillForm(['new_photos' => [UploadedFile::fake()->create('fausse.jpg', 100, 'text/html')]])
            ->call('save')->assertHasFormErrors(['new_photos']);
        $this->assertSame(0, $room->fresh()->getMedia('*')->filter(fn ($m) => str_ends_with($m->file_name, '.php'))->count());
    }

    public function test_hostile_query_strings_never_crash(): void
    {
        foreach (["' OR 1=1 --", '../../etc/passwd', '2027-02-30', str_repeat('9', 400), '<script>', '%00'] as $v) {
            $r = $this->get('/reserver?check_in='.urlencode($v).'&nights='.urlencode($v).'&adults='.urlencode($v));
            $this->assertContains($r->status(), [200, 302], "réponse inattendue pour $v");
        }
        $this->get('/reserver?check_in[]=x&nights[]=1')->assertStatus(302);
        $this->get('/chambres/'.urlencode("x' OR '1'='1"))->assertNotFound();
        $this->get('/reservation/'.urlencode("' OR 1=1"))->assertNotFound();
    }

    public function test_no_secret_or_debug_file_is_public(): void
    {
        foreach (['.env', '.env.example', 'composer.json', 'storage/logs/laravel.log', 'phpunit.xml'] as $f) {
            $this->assertFileDoesNotExist(public_path($f));
        }
        $this->assertFalse(File::exists(public_path('robots.txt')), 'robots.txt doit rester dynamique');
        $this->assertStringContainsString('APP_DEBUG=false', (string) file_get_contents(base_path('LISEZMOI.md')));
        $this->assertStringContainsString('.env', (string) file_get_contents(base_path('.gitignore')));
    }

    public function test_layout_never_forces_desktop_columns_inline(): void
    {
        // régression sprint 22 : une grille forcée en ligne empêchait l'affichage mobile des pages de réservation
        foreach (File::allFiles(resource_path('views')) as $f) {
            $this->assertDoesNotMatchRegularExpression('/style="[^"]*grid-template-columns/', $f->getContents(), $f->getRelativePathname());
        }
    }
}
