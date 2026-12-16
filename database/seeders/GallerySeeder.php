<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Gallery\AddGalleryPhotos;
use App\Enums\GalleryCategory;
use App\Models\GalleryPhoto;
use Illuminate\Database\Seeder;

/**
 * Remplit la galerie au premier lancement (rien si elle contient déjà des photos : jamais d'écrasement).
 * Fichiers et légendes : database/seeders/media/galerie/manifest.json.
 * « real: true » = photo réelle du riad ; « false » = image d'illustration, à remplacer depuis l'admin.
 */
class GallerySeeder extends Seeder
{
    private const DIR = 'seeders/media/galerie/';

    public function run(): void
    {
        if (GalleryPhoto::query()->exists()) {
            return;
        }
        /** @var list<array{file:string, category:string, title:string, title_en?:string, real?:bool, credit?:string}> $items */
        $items = json_decode((string) file_get_contents(database_path(self::DIR.'manifest.json')), true, flags: JSON_THROW_ON_ERROR);

        // En tests, quelques photos suffisent : convertir les 140 prendrait ~80 s par test qui seed.
        if (app()->runningUnitTests()) {
            $items = array_slice($items, 0, 8);
        }

        foreach (array_values($items) as $pos => $it) {
            $file = database_path(self::DIR.$it['file']);
            if (! is_file($file)) {
                continue;
            }
            $photo = GalleryPhoto::query()->create([
                'category' => GalleryCategory::from($it['category']),
                'title' => $it['title'],
                'is_published' => true,
                'position' => $pos + 1,
                'translations' => isset($it['title_en']) ? ['en' => ['title' => $it['title_en']]] : null,
            ]);
            $photo->addMedia($file)->preservingOriginal()
                ->withCustomProperties(AddGalleryPhotos::dimensions($file) + ['illustration' => ! ($it['real'] ?? false)] + (isset($it['credit']) ? ['credit' => $it['credit']] : []))
                ->toMediaCollection('photo');
        }
    }
}
