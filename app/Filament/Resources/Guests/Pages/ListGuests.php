<?php

namespace App\Filament\Resources\Guests\Pages;

use App\Exports\AdminExports;
use App\Filament\Resources\Guests\GuestResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListGuests extends ListRecords
{
    protected static string $resource = GuestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Exporter (Excel / CSV)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn () => AdminExports::guests()),
            CreateAction::make(),
        ];
    }
}
