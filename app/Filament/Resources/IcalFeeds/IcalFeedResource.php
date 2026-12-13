<?php

declare(strict_types=1);

namespace App\Filament\Resources\IcalFeeds;

use App\Actions\Calendar\DeleteIcalFeed;
use App\Actions\Calendar\SyncIcalFeed;
use App\Filament\Resources\IcalFeeds\Pages\CreateIcalFeed;
use App\Filament\Resources\IcalFeeds\Pages\EditIcalFeed;
use App\Filament\Resources\IcalFeeds\Pages\ListIcalFeeds;
use App\Filament\Support\FrenchLabels;
use App\Filament\Support\ReceptionCannotDelete;
use App\Models\IcalFeed;
use App\Models\RoomUnit;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Calendriers Airbnb / Booking.com importés + liens d'export à coller sur ces plateformes.
 */
class IcalFeedResource extends Resource
{
    use FrenchLabels, ReceptionCannotDelete;

    protected static ?string $model = IcalFeed::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPathRoundedSquare;

    protected static ?string $modelLabel = 'calendrier externe';

    protected static ?string $pluralModelLabel = 'calendriers externes';

    protected static ?string $navigationLabel = 'Synchro Airbnb / Booking';

    protected static string|\UnitEnum|null $navigationGroup = 'Hébergement';

    protected static ?string $slug = 'calendriers';

    /** @return array<int,string> */
    public static function unitOptions(): array
    {
        return RoomUnit::query()->with('room')->where('status', '!=', 'retired')->get()
            ->sortBy(fn (RoomUnit $u) => [$u->room->position ?? 0, $u->code])
            ->mapWithKeys(fn (RoomUnit $u) => [$u->id => ($u->room->name ?? '?').' · '.$u->code])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Calendrier à importer')->columns(2)->schema([
                Select::make('room_unit_id')->label('Unité')->options(fn () => self::unitOptions())->required()->searchable(),
                TextInput::make('name')->label('Plateforme')->placeholder('Airbnb, Booking.com…')->required()->maxLength(60),
                TextInput::make('url')->label('Lien iCal de la plateforme (export)')->required()->url()->maxLength(2000)->columnSpanFull()
                    ->helperText('Airbnb : Calendrier → Disponibilités → Connecter des calendriers → Exporter. Booking.com : Tarifs et disponibilités → Synchroniser les calendriers.')
                    ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                        try {
                            SyncIcalFeed::assertSafeUrl((string) $value);
                        } catch (\InvalidArgumentException $e) {
                            $fail($e->getMessage());
                        }
                    }),
                Toggle::make('is_active')->label('Synchronisation active')->default(true),
            ]),
            Section::make('Lien à coller sur la plateforme (import)')->visibleOn('edit')->schema([
                TextEntry::make('export')->hiddenLabel()->copyable()
                    ->state(fn (?IcalFeed $record) => $record?->exportUrl())
                    ->helperText('Collez ce lien dans la plateforme pour qu\'elle bloque les nuits vendues sur le site et ailleurs.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('unit.room'))
            ->columns([
                TextColumn::make('name')->label('Plateforme')->searchable(),
                TextColumn::make('unit')->label('Unité')->state(fn (IcalFeed $r) => ($r->unit->room->name ?? '?').' · '.$r->unit->code),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('last_synced_at')->label('Dernière synchro')->since()->placeholder('jamais'),
                TextColumn::make('last_status')->label('État')->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'ok' => 'OK', 'conflict' => 'Conflit', 'error' => 'Erreur', default => '—'
                    })
                    ->color(fn (?string $state) => match ($state) {
                        'ok' => 'success', 'conflict' => 'warning', 'error' => 'danger', default => 'gray'
                    })
                    ->tooltip(fn (IcalFeed $r) => $r->last_error ?? implode(', ', $r->conflicts ?? [])),
            ])
            ->recordActions([
                Action::make('sync')->label('Synchroniser')->icon(Heroicon::OutlinedArrowPath)
                    ->action(function (IcalFeed $record): void {
                        $r = app(SyncIcalFeed::class)->handle($record);
                        $record->refresh();
                        $n = Notification::make()->title($record->last_status === 'error' ? 'Erreur : '.$record->last_error
                            : sprintf('%d ajoutée(s), %d retirée(s), %d conflit(s)', $r['added'], $r['removed'], count($r['conflicts'])));
                        ($record->last_status === 'ok' ? $n->success() : $n->warning())->send();
                    }),
                EditAction::make(),
                Action::make('remove')->label('Supprimer')->icon(Heroicon::OutlinedTrash)->color('danger')->requiresConfirmation()
                    ->visible(fn (IcalFeed $record): bool => static::canDelete($record))
                    ->modalDescription('Les blocages à venir créés par ce calendrier seront libérés.')
                    ->action(fn (IcalFeed $record) => app(DeleteIcalFeed::class)->handle($record)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListIcalFeeds::route('/'), 'create' => CreateIcalFeed::route('/create'), 'edit' => EditIcalFeed::route('/{record}/edit')];
    }
}
