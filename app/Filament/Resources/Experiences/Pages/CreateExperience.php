<?php

declare(strict_types=1);

namespace App\Filament\Resources\Experiences\Pages;

use App\Filament\Resources\Experiences\ExperienceResource;
use App\Filament\Support\HandlesPhotoUploads;
use Filament\Resources\Pages\CreateRecord;

class CreateExperience extends CreateRecord
{
    use HandlesPhotoUploads;

    protected static string $resource = ExperienceResource::class;

    protected function photoCollection(): string
    {
        return 'photo';
    }
}
