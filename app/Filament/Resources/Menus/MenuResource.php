<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus;

use App\Enums\MealType;
use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Filament\Support\AdminOnly;
use App\Filament\Support\Fields;
use App\Filament\Support\FrenchLabels;
use App\Models\Menu;
use App\Models\MenuItem;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Menus petit-déjeuner / déjeuner / dîner, avec rubriques et plats imbriqués.
 */
class MenuResource extends Resource
{
    use AdminOnly;
    use FrenchLabels;

    protected static ?string $model = Menu::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $modelLabel = 'menu';

    protected static ?string $pluralModelLabel = 'menus (la table)';

    protected static string|\UnitEnum|null $navigationGroup = 'Contenu du site';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Le menu')->columns(3)->schema([
                Select::make('meal_type')->label('Repas')->options(MealType::options())->required(),
                TextInput::make('name')->label('Titre')->required()->maxLength(120)->columnSpan(2),
                TextInput::make('intro')->label('Introduction')->maxLength(255)->columnSpanFull(),
                TimePicker::make('served_from')->label('Servi de')->seconds(false),
                TimePicker::make('served_until')->label('à')->seconds(false)->after('served_from'),
                Fields::money('price_cents', 'Prix du menu / pers.', required: false)->helperText('Vide = à la carte'),
                Toggle::make('is_included_in_stay')->label('Inclus dans le prix de la chambre'),
                TextInput::make('booking_note')->label('Note de réservation')->maxLength(255)->placeholder('Sur réservation avant 14 h')->columnSpan(2),
                Fields::position(),
                Toggle::make('is_published')->label('Publié sur le site'),
            ]),
            Fields::english(['name' => ['Nom du menu', 'text', 160], 'intro' => ['Introduction', 'textarea', 1000], 'booking_note' => ['Note de réservation', 'text', 255]]),
            Section::make('Rubriques et plats')->schema([
                Repeater::make('sections')->label('')->relationship('sections')
                    ->orderColumn('position')->reorderableWithButtons()->collapsible()->cloneable()
                    ->itemLabel(fn (array $state) => $state['name'] ?? null)
                    ->addActionLabel('Ajouter une rubrique')
                    ->schema([
                        TextInput::make('name')->label('Rubrique')->required()->maxLength(120)->placeholder('Entrées, Plats, Douceurs…'),
                        TextInput::make('translations.en.name')->label('Rubrique (EN)')->maxLength(120)->placeholder('Starters, Mains, Sweets…'),
                        Repeater::make('items')->label('Plats')->relationship('items')
                            ->orderColumn('position')->reorderableWithButtons()->collapsed(false)
                            ->itemLabel(fn (array $state) => $state['name'] ?? null)
                            ->addActionLabel('Ajouter un plat')
                            ->columns(4)
                            ->schema([
                                TextInput::make('name')->label('Plat')->required()->maxLength(160)->columnSpan(2),
                                TextInput::make('name_ar')->label('Nom arabe')->maxLength(160)->extraInputAttributes(['dir' => 'rtl']),
                                Fields::money('price_cents', 'Prix', required: false),
                                TextInput::make('description')->label('Description')->maxLength(500)->columnSpan(3),
                                Toggle::make('is_available')->label('Disponible')->default(true)->inline(false),
                                TextInput::make('translations.en.name')->label('Plat (EN)')->maxLength(160)->columnSpan(2),
                                TextInput::make('translations.en.description')->label('Description (EN)')->maxLength(500)->columnSpan(2),
                                CheckboxList::make('tags')->label('Mentions')->options(MenuItem::TAGS)->columns(3)->columnSpanFull(),
                            ]),
                    ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->columns([
                TextColumn::make('meal_type')->label('Repas')->badge()->formatStateUsing(fn (MealType $state) => $state->label()),
                TextColumn::make('name')->label('Titre')->searchable(),
                TextColumn::make('hours')->label('Horaires')->state(fn (Menu $m) => $m->hoursText()),
                TextColumn::make('sections_count')->counts('sections')->label('Rubriques'),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->filters([SelectFilter::make('meal_type')->label('Repas')->options(MealType::options()), TrashedFilter::make()])
            ->recordActions([EditAction::make(), DeleteAction::make(), RestoreAction::make()]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenus::route('/'),
            'create' => CreateMenu::route('/create'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }
}
