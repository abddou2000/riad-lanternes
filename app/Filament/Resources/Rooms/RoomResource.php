<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rooms;

use App\Actions\Rooms\DeleteRoom;
use App\Domain\Booking\BookingException;
use App\Domain\Pricing\Money;
use App\Filament\Resources\Rooms\Pages\CreateRoom;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Filament\Resources\Rooms\Pages\ListRooms;
use App\Filament\Resources\Rooms\RelationManagers\PhotosRelationManager;
use App\Filament\Resources\Rooms\RelationManagers\RatesRelationManager;
use App\Filament\Resources\Rooms\RelationManagers\UnitsRelationManager;
use App\Filament\Support\AdminOnly;
use App\Filament\Support\Fields;
use App\Filament\Support\FrenchLabels;
use App\Filament\Support\PhotoUploads;
use App\Models\Room;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class RoomResource extends Resource
{
    use AdminOnly;
    use FrenchLabels;

    protected static ?string $model = Room::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?string $modelLabel = 'chambre';

    protected static ?string $pluralModelLabel = 'chambres';

    protected static string|\UnitEnum|null $navigationGroup = 'Hébergement';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('La chambre')->columns(2)->schema([
                TextInput::make('name')->label('Nom')->required()->maxLength(80)->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?Room $record): void {
                        if ($record === null && blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('name_ar')->label('Nom en arabe')->maxLength(80)->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                TextInput::make('slug')->label('Adresse web (slug)')->required()->maxLength(80)->alphaDash()->unique(ignoreRecord: true)
                    ->helperText('Utilisée dans l\'URL : /chambres/slug'),
                TextInput::make('type')->label('Type')->required()->maxLength(60)->placeholder('Chambre double, Suite terrasse…'),
                TextInput::make('surface_m2')->label('Surface')->numeric()->integer()->minValue(1)->suffix('m²'),
                TextInput::make('bed_setup')->label('Literie')->maxLength(80)->placeholder('lit 160'),
                TextInput::make('short_description')->label('Phrase courte')->maxLength(255)->columnSpanFull(),
                Textarea::make('description')->label('Description')->rows(5)->columnSpanFull(),
            ]),
            Section::make('Capacité et prix')->columns(4)->schema([
                TextInput::make('max_adults')->label('Adultes max')->numeric()->integer()->minValue(1)->maxValue(20)->required()->default(2),
                TextInput::make('max_children')->label('Enfants max')->numeric()->integer()->minValue(0)->maxValue(20)->required()->default(0),
                TextInput::make('max_guests')->label('Personnes max')->numeric()->integer()->minValue(1)->maxValue(20)->required()->default(2)
                    ->rules([fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get): void {
                        $a = (int) $get('max_adults');
                        $c = (int) $get('max_children');
                        if ((int) $value < $a || (int) $value > $a + $c) {
                            $fail('Doit être entre le nombre d\'adultes et adultes + enfants.');
                        }
                    }]),
                Fields::money('base_price_cents', 'Prix de base / nuit'),
            ]),
            Fields::english([
                'name' => ['Nom', 'text', 80], 'type' => ['Type', 'text', 80], 'bed_setup' => ['Literie', 'text', 120],
                'photo_alt' => ['Texte de la photo', 'text', 160],
                'short_description' => ['Description courte', 'textarea', 300], 'description' => ['Description', 'textarea', 5000],
            ]),
            Section::make('Équipements')->schema([
                CheckboxList::make('amenities')->hiddenLabel()->relationship('amenities', 'name')->columns(3)->bulkToggleable(),
            ])->collapsible(),
            Section::make('Photos et affichage')->columns(3)->schema([
                PhotoUploads::field(),
                TextInput::make('photo_alt')->label('Texte alternatif de la photo')->maxLength(255)->columnSpan(2),
                TextInput::make('photo_position')->label('Cadrage de la photo')->default('50% 50%')->maxLength(20)->helperText('ex. 30% 50%'),
                Fields::position(),
                Toggle::make('is_published')->label('Publiée sur le site')->default(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                ImageColumn::make('photo')->label('')->state(fn (Room $r) => $r->getFirstMediaUrl('photos', 's') ?: null)->extraImgAttributes(fn (Room $record): array => ['alt' => 'Photo '.$record->name]),
                TextColumn::make('name')->label('Nom')->searchable()->description(fn (Room $r) => $r->type),
                TextColumn::make('active_units_count')->counts('activeUnits')->label('Unités actives')->badge(),
                TextColumn::make('max_guests')->label('Pers. max'),
                TextColumn::make('base_price_cents')->label('Prix de base')->formatStateUsing(fn (int $state) => Money::mad($state)->format()),
                IconColumn::make('is_published')->label('Publiée')->boolean(),
            ])
            ->filters([TrashedFilter::make()])
            ->recordActions([
                EditAction::make(),
                Action::make('delete')->label('Supprimer')->icon(Heroicon::OutlinedTrash)->color('danger')->requiresConfirmation()
                    ->hidden(fn (Room $r) => $r->trashed())
                    ->action(function (Room $r): void {
                        try {
                            app(DeleteRoom::class)->handle($r);
                            Notification::make()->title('Chambre supprimée')->success()->send();
                        } catch (BookingException $e) {
                            Notification::make()->title('Suppression impossible')->body($e->getMessage())->danger()->send();
                        }
                    }),
                RestoreAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [UnitsRelationManager::class, RatesRelationManager::class, PhotosRelationManager::class];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRooms::route('/'),
            'create' => CreateRoom::route('/create'),
            'edit' => EditRoom::route('/{record}/edit'),
        ];
    }
}
