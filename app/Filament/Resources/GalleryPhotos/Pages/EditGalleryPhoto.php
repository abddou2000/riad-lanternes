<?php

declare(strict_types=1);

namespace App\Filament\Resources\GalleryPhotos\Pages;

use App\Filament\Resources\GalleryPhotos\GalleryPhotoResource;
use App\Filament\Support\HandlesPhotoUploads;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGalleryPhoto extends EditRecord
{
    use HandlesPhotoUploads;

    protected static string $resource = GalleryPhotoResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function photoCollection(): string
    {
        return 'photo';
    }
}
