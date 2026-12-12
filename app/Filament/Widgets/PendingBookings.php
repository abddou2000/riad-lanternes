<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingBookings extends TableWidget
{
    protected static ?int $sort = 2;

    // affiché directement avec la page : évite un aller-retour serveur par widget
    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Demandes à confirmer';

    public function table(Table $table): Table
    {
        return $table
            ->query(Booking::query()->where('status', BookingStatus::Pending->value)->with(['guest', 'rooms'])->orderBy('expires_at'))
            ->emptyStateHeading('Aucune demande en attente')
            ->paginated([5, 10, 25])->defaultPaginationPageOption(5) // jamais toute la liste d'un coup
            ->columns([
                TextColumn::make('reference')->label('Réf.')->weight('bold'),
                TextColumn::make('guest')->label('Client')->state(fn (Booking $b) => $b->guest->full_name),
                TextColumn::make('rooms_list')->label('Chambre')->state(fn (Booking $b) => $b->rooms->pluck('room_name')->implode(', ')),
                TextColumn::make('check_in')->label('Arrivée')->date('d/m/Y'),
                TextColumn::make('check_out')->label('Départ')->date('d/m/Y'),
                TextColumn::make('expires_at')->label('Expire')->since()->color('warning'),
            ])
            ->recordActions([Action::make('open')->label('Ouvrir')->url(fn (Booking $b) => BookingResource::getUrl('view', ['record' => $b]))]);
    }
}
