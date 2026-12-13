<?php

declare(strict_types=1);

namespace App\Filament\Resources\Experiences;

use App\Domain\Pricing\Money;
use App\Enums\PriceUnit;
use App\Filament\Resources\Experiences\Pages\CreateExperience;
use App\Filament\Resources\Experiences\Pages\EditExperience;
use App\Filament\Resources\Experiences\Pages\ListExperiences;
use App\Filament\Support\AdminOnly;
use App\Filament\Support\Fields;
use App\Filament\Support\FrenchLabels;
use App\Filament\Support\PhotoUploads;
use App\Models\Experience;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ExperienceResource extends Resource
{
    use AdminOnly;
    use FrenchLabels;

    protected static ?string $model = Experience::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $modelLabel = 'expérience';

    protected static ?string $pluralModelLabel = 'expériences / activités';

    protected static string|\UnitEnum|null $navigationGroup = 'Contenu du site';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(2)->schema([
                TextInput::make('title')->label('Titre')->required()->maxLength(120),
                TextInput::make('slug')->label('Adresse web (slug)')->required()->alphaDash()->maxLength(80)->unique(ignoreRecord: true),
                TextInput::make('summary')->label('Résumé')->maxLength(255)->columnSpanFull(),
                Textarea::make('description')->label('Description')->rows(6)->columnSpanFull(),
            ]),
            Section::make('Durée et prix')->columns(4)->schema([
                TextInput::make('duration_minutes')->label('Durée')->numeric()->integer()->minValue(1)->suffix('min')->required(),
                TextInput::make('duration_label')->label('Libellé (optionnel)')->maxLength(40)->placeholder('4 plats'),
                Fields::money('price_cents', 'Prix'),
                Select::make('price_unit')->label('Unité')->options(PriceUnit::options())->required()->default(PriceUnit::PerPerson->value),
                TextInput::make('max_people')->label('Personnes max')->numeric()->integer()->minValue(1),
                Toggle::make('is_bookable_as_extra')->label('Proposée en option à la réservation')->default(true)->columnSpan(2),
                Toggle::make('is_bookable_alone')->label('Réservable seule (sans séjour)')->default(false)->columnSpan(2)->live(),
                TextInput::make('daily_capacity')->label('Places par jour')->numeric()->integer()->minValue(1)->suffix('pers.')
                    ->helperText('Vide = pas de limite.')->visible(fn ($get) => (bool) $get('is_bookable_alone'))->columnSpan(2),
            ]),
            Fields::english([
                'title' => ['Titre', 'text', 160], 'duration_label' => ['Durée (texte libre)', 'text', 40],
                'summary' => ['Résumé', 'textarea', 300], 'description' => ['Description', 'textarea', 5000],
            ]),
            Section::make('Photo et affichage')->columns(2)->schema([
                PhotoUploads::field(false, 'Photo (remplace l\'actuelle)'),
                Fields::position(),
                Toggle::make('is_published')->label('Publiée sur le site'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                ImageColumn::make('photo')->label('')->state(fn (Experience $e) => $e->getFirstMediaUrl('photo', 's') ?: null)->extraImgAttributes(fn (Experience $record): array => ['alt' => 'Photo '.$record->title]),
                TextColumn::make('title')->label('Titre')->searchable(),
                TextColumn::make('price_cents')->label('Prix')->formatStateUsing(fn (int $state, Experience $e) => Money::mad($state)->format().' '.$e->price_unit->label()),
                TextColumn::make('duration')->label('Durée')->state(fn (Experience $e) => $e->durationText()),
                IconColumn::make('is_bookable_as_extra')->label('En option')->boolean(),
                IconColumn::make('is_published')->label('Publiée')->boolean(),
            ])
            ->filters([TrashedFilter::make()])
            ->recordActions([EditAction::make(), DeleteAction::make(), RestoreAction::make()]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExperiences::route('/'),
            'create' => CreateExperience::route('/create'),
            'edit' => EditExperience::route('/{record}/edit'),
        ];
    }
}
