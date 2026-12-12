<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Filament\Support\HandlesPhotoUploads;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditRoom extends EditRecord
{
    use HandlesPhotoUploads;

    protected static string $resource = RoomResource::class;

    protected function photoCollection(): string
    {
        return 'photos';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')->label('Voir sur le site')->url(fn () => route('rooms.show', $this->record))->openUrlInNewTab()
                ->visible(fn () => $this->record->is_published),
        ];
    }
}
