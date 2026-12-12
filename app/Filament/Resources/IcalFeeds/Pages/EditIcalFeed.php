<?php

declare(strict_types=1);

namespace App\Filament\Resources\IcalFeeds\Pages;

use App\Filament\Resources\IcalFeeds\IcalFeedResource;
use Filament\Resources\Pages\EditRecord;

class EditIcalFeed extends EditRecord
{
    protected static string $resource = IcalFeedResource::class;
}
