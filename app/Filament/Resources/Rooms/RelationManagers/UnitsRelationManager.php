<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rooms\RelationManagers;

use App\Actions\Rooms\ChangeUnitStatus;
use App\Actions\Rooms\DeleteRoomUnit;
use App\Domain\Booking\BookingException;
use App\Enums\UnitStatus;
use App\Models\RoomUnit;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Le « nombre de chambres » : chaque unité est une chambre physique réservable.
 */
class UnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'units';

    protected static ?string $title = 'Unités (nombre de chambres)';

    protected static ?string $modelLabel = 'unité';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Numéro / nom')->required()->maxLength(20)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->where('room_id', $this->getOwnerRecord()->getKey())),
            TextInput::make('notes')->label('Note interne')->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->description('Ajoutez une unité pour augmenter le nombre de chambres de ce type. Une unité avec des réservations à venir ne peut pas être retirée.')
            ->columns([
                TextColumn::make('code')->label('Unité'),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (UnitStatus $state) => $state->label())
                    ->color(fn (UnitStatus $state) => match ($state) {
                        UnitStatus::Active => 'success', UnitStatus::Maintenance => 'warning', UnitStatus::Retired => 'gray'
                    }),
                TextColumn::make('notes')->label('Note')->limit(40),
                TextColumn::make('ical')->label('Lien calendrier (iCal)')->state(fn (RoomUnit $record) => 'Copier le lien')
                    ->copyable()->copyableState(fn (RoomUnit $record) => $record->icalUrl())->color('primary')
                    ->tooltip('Toutes les nuits occupées de cette unité, à coller dans Airbnb / Booking.com'),
            ])
            ->headerActions([CreateAction::make()->label('Ajouter une unité')])
            ->recordActions([
                Action::make('status')->label('Statut')->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->schema([Select::make('status')->label('Statut')->options(UnitStatus::options())->required()])
                    ->fillForm(fn (RoomUnit $r) => ['status' => $r->status->value])
                    ->action(function (RoomUnit $r, array $data): void {
                        try {
                            app(ChangeUnitStatus::class)->handle($r, UnitStatus::from($data['status']));
                            Notification::make()->title('Statut mis à jour')->success()->send();
                        } catch (BookingException $e) {
                            Notification::make()->title('Impossible')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('remove')->label('Retirer')->icon(Heroicon::OutlinedTrash)->color('danger')->requiresConfirmation()
                    ->modalDescription('Une unité jamais utilisée est supprimée. Une unité avec un historique passe « retirée » (l\'historique est conservé).')
                    ->hidden(fn (RoomUnit $r) => $r->status === UnitStatus::Retired)
                    ->action(function (RoomUnit $r): void {
                        try {
                            app(DeleteRoomUnit::class)->handle($r);
                            Notification::make()->title('Unité retirée')->success()->send();
                        } catch (BookingException $e) {
                            Notification::make()->title('Impossible')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }
}
