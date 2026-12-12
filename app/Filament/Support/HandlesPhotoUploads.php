<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Spatie\MediaLibrary\HasMedia;

/**
 * À utiliser dans les pages Create/Edit d'une ressource qui a un champ PhotoUploads::field().
 */
trait HandlesPhotoUploads
{
    /** @var array<int|string,string>|string|null */
    protected array|string|null $pendingPhotos = null;

    abstract protected function photoCollection(): string;

    /** @param array<string,mixed> $data @return array<string,mixed> */
    protected function pullPhotos(array $data): array
    {
        $this->pendingPhotos = $data['new_photos'] ?? null;
        unset($data['new_photos']);

        return $data;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->pullPhotos($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->pullPhotos($data);
    }

    protected function attachPendingPhotos(): void
    {
        $record = $this->getRecord();
        if ($record instanceof HasMedia && $this->pendingPhotos) {
            PhotoUploads::attach($record, $this->pendingPhotos, $this->photoCollection());
            $this->pendingPhotos = null;
            $this->data['new_photos'] = [];
        }
    }

    protected function afterCreate(): void
    {
        $this->attachPendingPhotos();
    }

    protected function afterSave(): void
    {
        $this->attachPendingPhotos();
    }
}
