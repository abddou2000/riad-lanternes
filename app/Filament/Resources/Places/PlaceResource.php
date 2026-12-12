<?php

declare(strict_types=1);

namespace App\Filament\Resources\Places;

use App\Enums\TravelMode;
use App\Filament\Resources\Places\Pages\CreatePlace;
use App\Filament\Resources\Places\Pages\EditPlace;
use App\Filament\Resources\Places\Pages\ListPlaces;
use App\Filament\Support\AdminOnly;
use App\Filament\Support\Fields;
use App\Filament\Support\FrenchLabels;
use App\Models\Place;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlaceResource extends Resource
{
    use AdminOnly;
    use FrenchLabels;

    protected static ?string $model = Place::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $modelLabel = 'lieu';

    protected static ?string $pluralModelLabel = 'Explorer (lieux)';

    protected static string|\UnitEnum|null $navigationGroup = 'Contenu du site';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nom')->required()->maxLength(120),
            TextInput::make('key')->label('Identifiant court')->required()->alphaDash()->maxLength(40)->unique(ignoreRecord: true),
            TextInput::make('category')->label('Catégorie')->maxLength(40)->placeholder('Souk, Monument, Jardin…'),
            TextInput::make('travel_minutes')->label('Temps d\'accès')->numeric()->integer()->minValue(1)->suffix('min')->required(),
            Select::make('travel_mode')->label('Mode')->options(TravelMode::options())->required()->default('walk'),
            TextInput::make('map_url')->label('Lien Google Maps')->url()->maxLength(500),
            TextInput::make('description')->label('Description courte')->maxLength(500)->columnSpanFull(),
            Fields::english(['name' => ['Nom', 'text', 120], 'category' => ['Catégorie', 'text', 40], 'description' => ['Description courte', 'textarea', 500]])->columnSpanFull(),
            Fields::position(),
            Toggle::make('is_published')->label('Publié')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('position')->reorderable('position')
            ->columns([
                TextColumn::make('name')->label('Lieu')->searchable(),
                TextColumn::make('travel')->label('Accès')->state(fn (Place $p) => $p->travel_minutes.' min '.$p->travel_mode->label()),
                TextColumn::make('category')->label('Catégorie'),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPlaces::route('/'), 'create' => CreatePlace::route('/create'), 'edit' => EditPlace::route('/{record}/edit')];
    }
}
