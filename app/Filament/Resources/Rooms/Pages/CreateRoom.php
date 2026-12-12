<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Filament\Support\HandlesPhotoUploads;
use Filament\Resources\Pages\CreateRecord;

class CreateRoom extends CreateRecord
{
    use HandlesPhotoUploads;

    protected static string $resource = RoomResource::class;

    protected function photoCollection(): string
    {
        return 'photos';
    }

    protected function afterCreate(): void
    {
        $this->attachPendingPhotos();
        // Une chambre neuve a au moins une unité réservable.
        if ($this->record->units()->count() === 0) {
            $this->record->units()->create(['code' => $this->record->name]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
