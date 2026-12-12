<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;

/**
 * Upload de photos vers la médiathèque (spatie/laravel-medialibrary) sans plugin :
 * champ temporaire « new_photos », puis rattachement après l'enregistrement.
 */
final class PhotoUploads
{
    public static function field(bool $multiple = true, string $label = 'Ajouter des photos'): FileUpload
    {
        return FileUpload::make('new_photos')
            ->label($label)
            ->image()
            ->multiple($multiple)
            ->maxFiles($multiple ? 20 : 1)
            ->maxSize(12 * 1024)
            ->disk('local')
            ->directory('uploads-tmp')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->helperText('JPG, PNG ou WebP, 12 Mo max. Les versions optimisées sont générées automatiquement.')
            ->columnSpanFull();
    }

    /** @param array<int|string, string>|string|null $paths */
    public static function attach(HasMedia $record, array|string|null $paths, string $collection): void
    {
        foreach ((array) $paths as $path) {
            if (! is_string($path) || ! Storage::disk('local')->exists($path)) {
                continue;
            }
            $record->addMediaFromDisk($path, 'local')->toMediaCollection($collection);
        }
    }
}
