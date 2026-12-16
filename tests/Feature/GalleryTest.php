<?php

namespace Tests\Feature;

use App\Actions\Gallery\AddGalleryPhotos;
use App\Enums\GalleryCategory;
use App\Filament\Resources\GalleryPhotos\GalleryPhotoResource;
use App\Filament\Resources\GalleryPhotos\Pages\CreateGalleryPhoto;
use App\Filament\Resources\GalleryPhotos\Pages\EditGalleryPhoto;
use App\Filament\Resources\GalleryPhotos\Pages\ListGalleryPhotos;
use App\Models\GalleryPhoto;
use App\Models\User;
use Database\Seeders\GallerySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Galerie photos : page publique (FR/EN, filtres, photos masquées), administration
 * (ajout simple et en lot, rubrique, visibilité, ordre, suppression) et remplissage initial.
 */
class GalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function photo(GalleryCategory $c, array $attrs = []): GalleryPhoto
    {
        $p = GalleryPhoto::query()->create($attrs + ['category' => $c, 'position' => GalleryPhoto::nextPosition()]);
        $p->addMedia(UploadedFile::fake()->image('p.jpg', 1200, 800))->toMediaCollection('photo');

        return $p;
    }

    public function test_seeder_fills_the_gallery_once_with_captioned_photos_in_both_languages(): void
    {
        $items = json_decode((string) file_get_contents(database_path('seeders/media/galerie/manifest.json')), true);
        $this->assertCount(140, $items, 'la galerie livrée compte 140 photos');
        $this->assertCount(140, array_unique(array_column($items, 'file')));
        foreach ($items as $it) {
            $this->assertFileExists(database_path('seeders/media/galerie/'.$it['file']));
            $this->assertNotNull(\App\Enums\GalleryCategory::tryFrom($it['category']), $it['file']);
            $this->assertNotEmpty($it['title']);
            $this->assertNotEmpty($it['title_en'] ?? null, $it['file']);
        }

        $this->seed(GallerySeeder::class);
        $n = GalleryPhoto::query()->count();
        $this->assertSame(8, $n, 'en tests, le seeder se limite à 8 photos (vitesse)');
        $this->assertSame($n, GalleryPhoto::query()->whereHas('media')->count(), 'chaque fiche a sa photo');
        $first = GalleryPhoto::query()->published()->firstOrFail();
        $this->assertNotEmpty($first->getFirstMedia('photo')->getCustomProperty('width'));
        $this->assertTrue(GalleryPhoto::query()->get()->contains(fn (GalleryPhoto $p) => $p->isIllustration()));
        $this->assertTrue(GalleryPhoto::query()->get()->contains(fn (GalleryPhoto $p) => ! $p->isIllustration()));

        $this->seed(GallerySeeder::class);
        $this->assertSame($n, GalleryPhoto::query()->count(), 'relancer le seeder ne duplique rien');

        $this->get('/galerie')->assertOk()->assertSee($first->title)->assertSee('data-gal', false);
        app()->setLocale('en');
        $en = $first->fresh()->title;
        app()->setLocale('fr');
        $this->get('/en/gallery')->assertOk()->assertSee('Gallery')->assertSee($en);
    }

    public function test_public_page_shows_only_visible_photos_and_one_filter_per_used_category(): void
    {
        $patio = $this->photo(GalleryCategory::Patio, ['title' => 'Oranger du patio']);
        $this->photo(GalleryCategory::Rooms, ['title' => 'Chambre Yasmine']);
        $this->photo(GalleryCategory::Rooms, ['title' => 'Photo cachée', 'is_published' => false]);
        GalleryPhoto::query()->create(['category' => GalleryCategory::Hammam, 'title' => 'Sans fichier', 'position' => 99]);

        $res = $this->get('/galerie')->assertOk();
        $res->assertSee('Oranger du patio')->assertSee('Chambre Yasmine')
            ->assertDontSee('Photo cachée')->assertDontSee('Sans fichier')
            ->assertSee('data-cat="patio"', false)->assertSee('data-cat="chambres"', false)
            ->assertDontSee('<button type="button" aria-pressed="false" data-cat="hammam"', false)
            ->assertSee('2 photos')
            ->assertSee('alt="Oranger du patio"', false)
            ->assertSee(route('gallery'), false); // lien dans le menu

        $patio->update(['alt' => 'Le patio et son oranger, à midi']);
        $this->get('/galerie')->assertSee('alt="Le patio et son oranger, à midi"', false);
    }

    public function test_empty_gallery_page_still_works(): void
    {
        $this->get('/galerie')->assertOk()->assertSee('La galerie arrive bientôt.');
        $this->get('/en/gallery')->assertOk()->assertSee('The gallery is coming soon.');
    }

    public function test_gallery_is_in_the_sitemap(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('gallery'), false)->assertSee(route('en.gallery'), false);
    }

    public function test_bulk_add_action_creates_one_photo_per_file_in_order_and_ignores_bad_paths(): void
    {
        Storage::fake('local');
        $this->photo(GalleryCategory::Patio);
        $paths = [];
        foreach (['a.jpg', 'b.png', 'c.webp'] as $f) {
            $paths[] = UploadedFile::fake()->image($f, 1000, 700)->store('uploads-tmp', 'local');
        }
        Storage::disk('local')->put('ailleurs/secret.jpg', 'x');

        $n = app(AddGalleryPhotos::class)->handle([...$paths, 'uploads-tmp/disparu.jpg', 'ailleurs/secret.jpg', 42], GalleryCategory::Terrace, false);

        $this->assertSame(3, $n);
        $added = GalleryPhoto::query()->where('category', 'terrasse')->orderBy('position')->get();
        $this->assertCount(3, $added);
        $this->assertSame([2, 3, 4], $added->pluck('position')->all());
        $this->assertFalse($added->contains('is_published', true));
        $this->assertSame(1000, $added->first()->getFirstMedia('photo')->getCustomProperty('width'));
        $this->assertTrue(Storage::disk('local')->exists('ailleurs/secret.jpg'), 'fichier hors du dossier d\'envoi jamais touché');
    }

    public function test_admin_screens_create_edit_toggle_bulk_and_delete(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateGalleryPhoto::class)
            ->fillForm(['category' => 'patio', 'title' => 'Fontaine', 'new_photos' => [UploadedFile::fake()->image('f.jpg', 900, 600)]])
            ->call('create')->assertHasNoFormErrors();
        $p = GalleryPhoto::query()->where('title', 'Fontaine')->firstOrFail();
        $this->assertTrue($p->hasMedia('photo'));
        $this->assertTrue($p->is_published);

        // photo obligatoire à la création, mauvais fichier refusé
        Livewire::test(CreateGalleryPhoto::class)->fillForm(['category' => 'patio'])->call('create')->assertHasFormErrors(['new_photos']);
        Livewire::test(CreateGalleryPhoto::class)
            ->fillForm(['category' => 'patio', 'new_photos' => [UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]])
            ->call('create')->assertHasFormErrors(['new_photos']);
        $this->assertSame(1, GalleryPhoto::query()->count());

        // modification sans nouvelle photo : on garde l'actuelle
        $mediaId = $p->getFirstMedia('photo')->id;
        Livewire::test(EditGalleryPhoto::class, ['record' => $p->getRouteKey()])
            ->fillForm(['title' => 'Fontaine du patio', 'category' => 'details'])->call('save')->assertHasNoFormErrors();
        $p->refresh();
        $this->assertSame('Fontaine du patio', $p->title);
        $this->assertSame(GalleryCategory::Details, $p->category);
        $this->assertSame($mediaId, $p->getFirstMedia('photo')->id);

        // remplacement de la photo : une seule reste
        Livewire::test(EditGalleryPhoto::class, ['record' => $p->getRouteKey()])
            ->set('data.new_photos', UploadedFile::fake()->image('g.jpg', 800, 800))->call('save')->assertHasNoFormErrors();
        $this->assertSame(1, $p->fresh()->getMedia('photo')->count());
        $this->assertNotSame($mediaId, $p->fresh()->getFirstMedia('photo')->id);

        $q = $this->photo(GalleryCategory::Rooms);
        $r = $this->photo(GalleryCategory::Rooms);
        $list = Livewire::test(ListGalleryPhotos::class)->assertCanSeeTableRecords([$p, $q, $r]);
        $list->callTableBulkAction('hide', [$q, $r]);
        $this->assertFalse($q->fresh()->is_published);
        $list->callTableBulkAction('publish', [$q]);
        $this->assertTrue($q->fresh()->is_published);
        $list->callTableBulkAction('move', [$q, $r], data: ['category' => 'hammam']);
        $this->assertSame(GalleryCategory::Hammam, $r->fresh()->category);
        $list->filterTable('category', 'hammam')->assertCanSeeTableRecords([$q, $r])->assertCanNotSeeTableRecords([$p]);

        Livewire::test(ListGalleryPhotos::class)->callTableAction('delete', $p);
        $this->assertModelMissing($p);
        $this->assertDatabaseMissing('media', ['model_type' => GalleryPhoto::class, 'model_id' => $p->id]);
    }

    public function test_bulk_upload_header_action(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ListGalleryPhotos::class)
            ->callAction('bulkUpload', data: [
                'photos' => [UploadedFile::fake()->image('1.jpg', 800, 600), UploadedFile::fake()->image('2.jpg', 600, 800)],
                'category' => 'medina', 'is_published' => true,
            ])->assertHasNoActionErrors()->assertNotified('2 photo(s) ajoutée(s) à la galerie');
        $this->assertSame(2, GalleryPhoto::query()->where('category', 'medina')->whereHas('media')->count());

        Livewire::test(ListGalleryPhotos::class)->callAction('bulkUpload', data: ['photos' => [], 'category' => 'medina'])
            ->assertHasActionErrors(['photos']);
    }

    public function test_reception_staff_cannot_manage_the_gallery(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'reception']));
        $this->assertFalse(GalleryPhotoResource::canAccess());
        $this->get(GalleryPhotoResource::getUrl('index'))->assertForbidden();
    }
}
