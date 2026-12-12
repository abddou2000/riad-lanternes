<?php

namespace Tests\Functional;

use App\Filament\Pages\SettingsPage;
use App\Filament\Resources\Experiences\Pages\CreateExperience;
use App\Filament\Resources\Experiences\Pages\EditExperience;
use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Places\Pages\CreatePlace;
use App\Filament\Resources\Reviews\Pages\CreateReview;
use App\Filament\Resources\Rooms\Pages\CreateRoom;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Models\Experience;
use App\Models\ExperienceBooking;
use App\Models\Faq;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Sprint 21 — ce que l'admin saisit apparaît (ou disparaît) sur le site, en français et en anglais.
 */
class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_room_created_with_english_text_shows_on_both_sites_then_hides_when_unpublished(): void
    {
        Livewire::test(CreateRoom::class)->fillForm([
            'name' => 'Laymoun', 'slug' => 'laymoun', 'type' => 'Chambre double', 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2,
            'base_price_cents' => '1650', 'position' => 9, 'is_published' => true,
            'translations' => ['en' => ['name' => 'Lemon Room', 'type' => 'Double room']],
        ])->call('create')->assertHasNoFormErrors();

        $this->get('/chambres')->assertSee('Laymoun')->assertDontSee('Lemon Room');
        $this->get('/en/rooms')->assertSee('Lemon Room');
        $this->get('/chambres/laymoun')->assertOk()->assertSee("1\u{202F}650");
        $this->get('/reserver?check_in='.today()->addDays(30)->toDateString().'&nights=1&adults=2')->assertSee('Laymoun');

        $room = Room::query()->where('slug', 'laymoun')->firstOrFail();
        Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])->fillForm(['is_published' => false])->call('save')->assertHasNoFormErrors();
        $this->get('/chambres')->assertDontSee('Laymoun');
        $this->get('/chambres/laymoun')->assertNotFound();
        $this->get('/reserver?check_in='.today()->addDays(30)->toDateString().'&nights=1&adults=2')->assertDontSee('Laymoun');
    }

    public function test_missing_english_falls_back_to_french_never_to_blank(): void
    {
        Livewire::test(CreateFaq::class)->fillForm(['question' => 'Parking possible ?', 'answer' => 'Oui, à 200 m.', 'position' => 0, 'is_published' => true])
            ->call('create')->assertHasNoFormErrors();
        $this->get('/en/info')->assertOk()->assertSee('Parking possible ?');

        $faq = Faq::query()->where('question', 'Parking possible ?')->firstOrFail();
        Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()])
            ->fillForm(['translations' => ['en' => ['question' => 'Parking nearby?', 'answer' => 'Yes, 200 m away.']]])->call('save')->assertHasNoFormErrors();
        $this->get('/en/info')->assertSee('Parking nearby?')->assertDontSee('Parking possible ?');
        $this->get('/infos')->assertSee('Parking possible ?');
    }

    public function test_experience_toggle_controls_standalone_booking_form(): void
    {
        Livewire::test(CreateExperience::class)->fillForm([
            'title' => 'Atelier zellige', 'slug' => 'atelier-zellige', 'duration_minutes' => 120, 'price_cents' => '450', 'price_unit' => 'per_person',
            'max_people' => 6, 'is_bookable_as_extra' => true, 'is_bookable_alone' => true, 'daily_capacity' => 8, 'position' => 0, 'is_published' => true,
        ])->call('create')->assertHasNoFormErrors();
        $this->get('/experiences/atelier-zellige')->assertOk()->assertSee('name="people"', false);

        $x = Experience::query()->where('slug', 'atelier-zellige')->firstOrFail();
        Livewire::test(EditExperience::class, ['record' => $x->getRouteKey()])->fillForm(['is_bookable_alone' => false])->call('save')->assertHasNoFormErrors();
        $this->get('/experiences/atelier-zellige')->assertOk()->assertDontSee('name="people"', false);
        $this->post('/experiences/atelier-zellige', ['idempotency_key' => (string) Str::uuid(), 'date' => today()->addDays(9)->toDateString(), 'people' => 2,
            'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.com', 'phone' => '+212600000000', 'accept' => '1'])->assertSessionHasErrors('date');
        $this->assertSame(0, ExperienceBooking::query()->count());

        Livewire::test(EditExperience::class, ['record' => $x->getRouteKey()])->fillForm(['is_published' => false])->call('save')->assertHasNoFormErrors();
        $this->get('/experiences/atelier-zellige')->assertNotFound();
        $this->get('/en/experiences/atelier-zellige')->assertNotFound();
    }

    public function test_menu_place_and_review_reach_their_pages(): void
    {
        Livewire::test(CreateMenu::class)->fillForm([
            'meal_type' => 'lunch', 'name' => 'Déjeuner du patio', 'position' => 0, 'is_published' => true,
            'translations' => ['en' => ['name' => 'Patio lunch']],
            'sections' => [['name' => 'Salades', 'items' => [['name' => 'Zaalouk', 'price_cents' => '60', 'is_available' => true]]]],
        ])->call('create')->assertHasNoFormErrors();
        $this->get('/table')->assertSee('Déjeuner du patio')->assertSee('Zaalouk');
        $this->get('/en/dining')->assertSee('Patio lunch');

        Livewire::test(CreatePlace::class)->fillForm(['name' => 'Jardin secret', 'key' => 'jardin-secret', 'travel_minutes' => 5, 'travel_mode' => 'walk', 'position' => 0, 'is_published' => true])
            ->call('create')->assertHasNoFormErrors();
        $this->get('/explorer')->assertSee('Jardin secret');

        Livewire::test(CreateReview::class)->fillForm(['author' => 'Inès Testeuse', 'body' => 'Séjour parfait.', 'source' => 'Google', 'rating' => 5, 'is_published' => false])
            ->call('create')->assertHasNoFormErrors();
        $this->get('/')->assertDontSee('Inès Testeuse');
    }

    public function test_forms_refuse_bad_data(): void
    {
        $slug = Room::query()->value('slug');
        Livewire::test(CreateRoom::class)->fillForm(['name' => 'Doublon', 'slug' => $slug, 'type' => 'X', 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'base_price_cents' => '-5', 'position' => 0])
            ->call('create')->assertHasFormErrors(['slug', 'base_price_cents']);
        Livewire::test(CreateRoom::class)->fillForm(['name' => 'X', 'slug' => 'a b/c', 'type' => 'X', 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'base_price_cents' => '100', 'position' => 0])
            ->call('create')->assertHasFormErrors(['slug']);
        Livewire::test(CreatePlace::class)->fillForm(['name' => 'X', 'key' => 'x', 'travel_minutes' => 5, 'travel_mode' => 'walk', 'map_url' => 'javascript:alert(1)', 'position' => 0])
            ->call('create')->assertHasFormErrors(['map_url']);
        $this->assertSame(0, Room::query()->where('name', 'Doublon')->count());
    }

    public function test_settings_in_both_languages_reach_the_home_page(): void
    {
        Livewire::test(SettingsPage::class)->fillForm(['riad_name' => 'Riad Al Fanous', 'hero_title' => 'Bienvenue au patio', 'hero_title_en' => 'Welcome to the patio'])
            ->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertSee('Riad Al Fanous')->assertSee('Bienvenue au patio');
        $this->get('/en')->assertSee('Riad Al Fanous')->assertSee('Welcome to the patio')->assertDontSee('Bienvenue au patio');
    }
}
