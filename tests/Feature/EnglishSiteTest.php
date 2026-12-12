<?php

namespace Tests\Feature;

use App\Actions\Booking\TransitionBooking;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Faq;
use App\Models\Room;
use App\Notifications\BookingReceived;
use App\Notifications\BookingUpdated;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

class EnglishSiteTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    private function room(array $attrs = []): Room
    {
        return Room::factory()->withUnits(1)->create(array_merge([
            'slug' => 'zitoun', 'name' => 'Zitoun', 'type' => 'Chambre double', 'short_description' => 'Ouvre sur le patio.',
            'translations' => ['en' => ['type' => 'Double room', 'short_description' => 'Opens onto the patio.']],
        ], $attrs));
    }

    public function test_every_public_page_exists_in_english_with_lang_and_hreflang(): void
    {
        $room = $this->room();
        foreach (['/en', '/en/rooms', '/en/rooms/zitoun', '/en/dining', '/en/experiences', '/en/explore', '/en/info', '/en/legal-notice', '/en/privacy', '/en/book'] as $url) {
            $this->get($url)->assertOk()->assertSee('<html lang="en">', false);
        }
        $this->get('/en/rooms/zitoun')->assertSee('hreflang="fr" href="'.url('/chambres/zitoun').'"', false)
            ->assertSee('Double room')->assertSee('Opens onto the patio.')->assertDontSee('Chambre double');
        $this->get('/chambres/zitoun')->assertSee('<html lang="fr">', false)->assertSee('Chambre double')
            ->assertSee('hreflang="en" href="'.url('/en/rooms/zitoun').'"', false);
        $this->assertSame('Zitoun', $room->fresh()->name);
    }

    public function test_missing_translation_falls_back_to_french(): void
    {
        $this->room(['translations' => null]);
        Faq::query()->create(['question' => 'Peut-on venir en hiver ?', 'answer' => 'Oui.', 'is_published' => true, 'position' => 0]);
        $this->get('/en/rooms/zitoun')->assertOk()->assertSee('Chambre double');
        $this->get('/en/info')->assertSee('Peut-on venir en hiver ?');
    }

    public function test_interface_texts_are_english_and_links_stay_in_english(): void
    {
        $this->room();
        $res = $this->get('/en')->assertOk()
            ->assertSee('Check my dates')->assertSee('See the rooms')->assertSee(url('/en/rooms/zitoun'), false)
            ->assertDontSee('Vérifier mes dates');
        $res->assertSee('href="'.url('/').'"', false); // bouton FR
        $this->get('/en/book?check_in='.$this->future(10).'&nights=2&adults=2')->assertOk()
            ->assertSee('2 nights')->assertSee('Choose')->assertSee(url('/en/book/details'), false);
    }

    public function test_settings_have_english_versions_with_fallback(): void
    {
        $settings = app(Settings::class);
        $settings->set(['hero_title' => 'Le soir', 'hero_title_en' => 'At night', 'hero_lead' => 'Texte FR', 'hero_lead_en' => '']);
        $this->get('/en')->assertSee('At night')->assertSee('Texte FR');
        $this->get('/')->assertSee('Le soir')->assertDontSee('At night');
    }

    public function test_booking_in_english_stores_guest_locale_and_mails_are_english(): void
    {
        Notification::fake();
        $room = $this->room();
        $res = $this->post('/en/book', [
            'room' => 'zitoun', 'check_in' => $this->future(10), 'nights' => 2, 'adults' => 2, 'children' => 0,
            'first_name' => 'Emma', 'last_name' => 'Stone', 'email' => 'emma@example.com', 'phone' => '+44 7700 900123',
            'country' => 'GB', 'accept' => '1', 'idempotency_key' => (string) Str::uuid(),
        ]);
        $res->assertRedirect();
        $this->assertStringStartsWith(url('/en/booking/'), (string) $res->headers->get('Location'));
        $booking = Booking::query()->with('guest')->firstOrFail();
        $this->assertSame('en', $booking->guest->locale);

        Notification::assertSentTo(new AnonymousNotifiable, BookingReceived::class, function (BookingReceived $n, $ch, $to) {
            return $n->forGuest ? $n->locale === 'en' : $n->locale === 'fr';
        });

        $this->get((string) $res->headers->get('Location'))->assertOk()->assertSee('Request received.')->assertSee('Thank you Emma!');

        app(TransitionBooking::class)->handle($booking, BookingStatus::Confirmed);
        Notification::assertSentTo(new AnonymousNotifiable, BookingUpdated::class, fn (BookingUpdated $n) => $n->locale === 'en');

        app()->setLocale('en');
        $html = (string) (new BookingUpdated($booking, BookingUpdated::CONFIRMED))->toMail(new AnonymousNotifiable)->render();
        $this->assertStringContainsString('Good news: your stay is confirmed.', $html);
        $this->assertStringContainsString(url('/en/booking/'.$booking->reference), $html);
    }

    public function test_validation_errors_are_english(): void
    {
        $this->room();
        $this->from('/en/book/details')->post('/en/book', ['room' => 'zitoun'])->assertRedirect()->assertSessionHasErrors('check_in');
        $this->assertStringContainsString('arrival date', implode(' ', session('errors')->all()));
        $this->assertStringNotContainsString('obligatoire', implode(' ', session('errors')->all()));
    }

    public function test_sitemap_lists_both_languages(): void
    {
        $this->room();
        $this->get('/sitemap.xml')->assertOk()->assertSee(url('/en/rooms/zitoun'), false)->assertSee(url('/chambres/zitoun'), false)
            ->assertSee('hreflang="en"', false);
    }
}
