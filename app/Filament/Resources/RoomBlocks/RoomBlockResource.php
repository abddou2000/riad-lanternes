<?php

declare(strict_types=1);

namespace App\Filament\Resources\RoomBlocks;

use App\Actions\Rooms\UnblockRoomUnit;
use App\Enums\UnitStatus;
use App\Filament\Resources\RoomBlocks\Pages\CreateRoomBlock;
use App\Filament\Resources\RoomBlocks\Pages\ListRoomBlocks;
use App\Filament\Support\FrenchLabels;
use App\Models\RoomBlock;
use App\Models\RoomUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Fermeture d'une unité (travaux, usage privé). Création / levée via Actions transactionnelles.
 */
class RoomBlockResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = RoomBlock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static ?string $modelLabel = 'blocage';

    protected static ?string $pluralModelLabel = 'blocages de chambres';

    protected static ?string $navigationLabel = 'Blocages (fermetures)';

    protected static string|\UnitEnum|null $navigationGroup = 'Hébergement';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('room_unit_id')->label('Unité')->required()->searchable()->preload()
                ->options(fn () => RoomUnit::query()->with('room')->where('status', '<>', UnitStatus::Retired->value)->get()
                    ->mapWithKeys(fn (RoomUnit $u) => [$u->id => $u->room->name.' · '.$u->code])),
            TextInput::make('reason')->label('Motif')->maxLength(255)->placeholder('Peinture, usage privé…'),
            DatePicker::make('starts_on')->label('Du (inclus)')->required()->native(false)->displayFormat('d/m/Y'),
            DatePicker::make('ends_on')->label('Au (exclu)')->required()->native(false)->displayFormat('d/m/Y')->after('starts_on'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('starts_on', 'desc')
            ->columns([
                TextColumn::make('unit.room.name')->label('Chambre'),
                TextColumn::make('unit.code')->label('Unité'),
                TextColumn::make('starts_on')->label('Du')->date('d/m/Y'),
                TextColumn::make('ends_on')->label('Au (exclu)')->date('d/m/Y'),
                TextColumn::make('reason')->label('Motif'),
            ])
            ->recordActions([
                Action::make('lift')->label('Lever le blocage')->icon(Heroicon::OutlinedLockOpen)->color('danger')->requiresConfirmation()
                    ->action(function (RoomBlock $b): void {
                        app(UnblockRoomUnit::class)->handle($b);
                        Notification::make()->title('Blocage levé')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRoomBlocks::route('/'), 'create' => CreateRoomBlock::route('/create')];
    }
}
