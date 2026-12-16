<?php

declare(strict_types=1);

namespace App\Filament\Resources\GalleryPhotos\Pages;

use App\Filament\Resources\GalleryPhotos\GalleryPhotoResource;
use App\Filament\Support\HandlesPhotoUploads;
use Filament\Resources\Pages\CreateRecord;

class CreateGalleryPhoto extends CreateRecord
{
    use HandlesPhotoUploads;

    protected static string $resource = GalleryPhotoResource::class;

    protected function photoCollection(): string
    {
        return 'photo';
    }
}
