<?php

declare(strict_types=1);

namespace App\Actions\Gallery;

use App\Enums\GalleryCategory;
use App\Models\GalleryPhoto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Ajout en lot : une fiche par fichier téléversé, à la suite de la galerie, dans l'ordre reçu.
 * Un fichier introuvable est ignoré ; si l'enregistrement d'une photo échoue, la fiche n'est pas créée.
 */
final class AddGalleryPhotos
{
    public const MAX_FILES = 50;

    /** @param array<int|string, mixed> $paths chemins sur le disque « local » (dossier uploads-tmp) */
    public function handle(array $paths, GalleryCategory $category, bool $published = true): int
    {
        $added = 0;
        $position = GalleryPhoto::nextPosition();
        foreach (array_slice(array_values($paths), 0, self::MAX_FILES) as $path) {
            if (! is_string($path) || ! str_starts_with($path, 'uploads-tmp/') || ! Storage::disk('local')->exists($path)) {
                continue;
            }
            DB::transaction(function () use ($path, $category, $published, $position, &$added): void {
                $photo = GalleryPhoto::query()->create([
                    'category' => $category, 'is_published' => $published, 'position' => $position + $added,
                ]);
                $photo->addMediaFromDisk($path, 'local')
                    ->withCustomProperties(self::dimensions(Storage::disk('local')->path($path)))
                    ->toMediaCollection('photo');
                $added++;
            });
        }

        return $added;
    }

    /**
     * Largeur/hauteur d'origine : la page publique réserve la place de chaque photo (pas de saut de mise en page).
     *
     * @return array{width?: int, height?: int}
     */
    public static function dimensions(string $file): array
    {
        $size = @getimagesize($file);

        return $size ? ['width' => (int) $size[0], 'height' => (int) $size[1]] : [];
    }
}
