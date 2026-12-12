<?php

declare(strict_types=1);

namespace App\Filament\Resources\IcalFeeds\Pages;

use App\Filament\Resources\IcalFeeds\IcalFeedResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListIcalFeeds extends ListRecords
{
    protected static string $resource = IcalFeedResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Ajouter un calendrier')];
    }
}
