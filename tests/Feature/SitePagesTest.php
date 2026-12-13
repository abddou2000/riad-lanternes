<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Support\Settings;
use Database\Seeders\RiadContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RiadContentSeeder::class);
    }

    public function test_every_public_page_responds(): void
    {
        foreach (['/', '/chambres', '/chambres/nouara', '/table', '/experiences', '/experiences/hammam-prive', '/explorer', '/infos', '/mentions-legales', '/confidentialite', '/reserver'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_theme_toggle_is_on_every_page_in_both_languages(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-theme-toggle', false)
            ->assertSee('Passer en mode clair')
            ->assertSee("localStorage.getItem('site-theme')", false);
        $this->get('/en')->assertOk()->assertSee('Switch to light mode');
    }

    public function test_home_is_driven_by_the_database(): void
    {
        $this->get('/')->assertSee('Le soir, on allume')->assertSee('Nouara')->assertSee('Sept chambres')->assertSee('Hammam privé')->assertSee('Jemaa el-Fna');

        app(Settings::class)->set(['riad_name' => 'Riad Test Lanternes']);
        Room::query()->where('slug', 'louz')->update(['is_published' => false]);

        $this->get('/')->assertSee('Riad Test Lanternes')->assertSee('Six chambres')->assertDontSee('href="'.route('rooms.show', 'louz').'"', false);
        $this->get('/chambres/louz')->assertNotFound();
    }

    public function test_table_lists_the_three_meals(): void
    {
        $this->get('/table')->assertSeeInOrder(['Petit-déjeuner', 'Déjeuner', 'Dîner'])->assertSee('Tajine de poulet');
    }
}
