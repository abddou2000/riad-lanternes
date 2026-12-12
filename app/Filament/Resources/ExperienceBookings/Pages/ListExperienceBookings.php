<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExperienceBookings\Pages;

use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use Filament\Resources\Pages\ListRecords;

class ListExperienceBookings extends ListRecords
{
    protected static string $resource = ExperienceBookingResource::class;
}
