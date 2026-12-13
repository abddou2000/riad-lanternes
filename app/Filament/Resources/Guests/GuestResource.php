<?php

declare(strict_types=1);

namespace App\Filament\Resources\Guests;

use App\Filament\Resources\Guests\Pages\CreateGuest;
use App\Filament\Resources\Guests\Pages\EditGuest;
use App\Filament\Resources\Guests\Pages\ListGuests;
use App\Filament\Support\FrenchLabels;
use App\Models\Guest;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GuestResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Guest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'client';

    protected static ?string $pluralModelLabel = 'clients';

    protected static string|\UnitEnum|null $navigationGroup = 'Réservations';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'last_name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('first_name')->label('Prénom')->required()->maxLength(80),
            TextInput::make('last_name')->label('Nom')->required()->maxLength(80),
            TextInput::make('email')->label('E-mail')->email()->required()->maxLength(190),
            TextInput::make('phone')->label('Téléphone')->tel()->maxLength(40),
            TextInput::make('country')->label('Pays (code)')->length(2)->placeholder('FR'),
            Textarea::make('notes')->label('Notes internes')->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')->label('Client')->state(fn (Guest $g) => $g->full_name)->searchable(['first_name', 'last_name']),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('phone')->label('Téléphone')->searchable()->placeholder('—'),
                TextColumn::make('country')->label('Pays'),
                TextColumn::make('bookings_count')->counts('bookings')->label('Séjours'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function canDelete($record): bool
    {
        return false; // l'historique des séjours doit rester complet
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListGuests::route('/'), 'create' => CreateGuest::route('/create'), 'edit' => EditGuest::route('/{record}/edit')];
    }
}
