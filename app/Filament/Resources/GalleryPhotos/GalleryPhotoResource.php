<?php

declare(strict_types=1);

namespace App\Filament\Resources\GalleryPhotos;

use App\Enums\GalleryCategory;
use App\Filament\Resources\GalleryPhotos\Pages\CreateGalleryPhoto;
use App\Filament\Resources\GalleryPhotos\Pages\EditGalleryPhoto;
use App\Filament\Resources\GalleryPhotos\Pages\ListGalleryPhotos;
use App\Filament\Support\AdminOnly;
use App\Filament\Support\Fields;
use App\Filament\Support\FrenchLabels;
use App\Filament\Support\PhotoUploads;
use App\Models\GalleryPhoto;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class GalleryPhotoResource extends Resource
{
    use AdminOnly;
    use FrenchLabels;

    protected static ?string $model = GalleryPhoto::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $modelLabel = 'photo de la galerie';

    protected static ?string $pluralModelLabel = 'Galerie photos';

    protected static string|\UnitEnum|null $navigationGroup = 'Contenu du site';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Photo')->schema([
                PhotoUploads::field(false, 'Photo')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->helperText('JPG, PNG ou WebP, 12 Mo max. En modification : laisser vide pour garder la photo actuelle.'),
            ]),
            Section::make('Informations')->columns(2)->schema([
                Select::make('category')->label('Rubrique')->options(GalleryCategory::options())->required()->native(false),
                TextInput::make('title')->label('Légende (optionnelle)')->maxLength(160),
                TextInput::make('alt')->label('Description pour l\'accessibilité et Google')->maxLength(200)->columnSpanFull()
                    ->helperText('Ce que montre la photo, en quelques mots. Vide = la légende est utilisée.'),
                Fields::english(['title' => ['Légende', 'text', 160], 'alt' => ['Description (accessibilité)', 'text', 200]])->columnSpanFull(),
                TextInput::make('position')->label('Ordre d\'affichage')->numeric()->integer()->minValue(0)->required()
                    ->default(fn (): int => GalleryPhoto::nextPosition()),
                Toggle::make('is_published')->label('Visible sur le site')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('media'))
            ->defaultSort('position')
            ->reorderable('position')
            ->paginated([24, 48, 96, 'all'])
            ->defaultPaginationPageOption(48)
            ->columns([
                ImageColumn::make('thumb')->label('')->state(fn (GalleryPhoto $record) => $record->getFirstMediaUrl('photo', 's') ?: null)
                    ->imageHeight(64)->extraImgAttributes(fn (GalleryPhoto $record): array => ['alt' => $record->altText(), 'loading' => 'lazy']),
                TextColumn::make('title')->label('Légende')->placeholder('—')->searchable()->limit(40),
                TextColumn::make('category')->label('Rubrique')->badge()->formatStateUsing(fn (GalleryCategory $state): string => $state->label()),
                TextColumn::make('source')->label('Origine')->badge()
                    ->state(fn (GalleryPhoto $record): string => $record->isIllustration() ? 'Illustration' : 'Photo du riad')
                    ->color(fn (string $state): string => $state === 'Illustration' ? 'warning' : 'success')
                    ->tooltip(fn (string $state): ?string => $state === 'Illustration' ? 'Image d\'illustration : à remplacer par une vraie photo du riad.' : null),
                ToggleColumn::make('is_published')->label('Visible'),
                TextColumn::make('position')->label('Ordre')->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')->label('Rubrique')->options(GalleryCategory::options()),
                TernaryFilter::make('is_published')->label('Visible sur le site'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')->label('Afficher sur le site')->icon(Heroicon::OutlinedEye)
                        ->action(fn (Collection $records) => self::bulkUpdate($records, ['is_published' => true], 'affichée(s)')),
                    BulkAction::make('hide')->label('Masquer du site')->icon(Heroicon::OutlinedEyeSlash)
                        ->action(fn (Collection $records) => self::bulkUpdate($records, ['is_published' => false], 'masquée(s)')),
                    BulkAction::make('move')->label('Changer de rubrique')->icon(Heroicon::OutlinedFolder)
                        ->schema([Select::make('category')->label('Nouvelle rubrique')->options(GalleryCategory::options())->required()])
                        ->action(fn (Collection $records, array $data) => self::bulkUpdate($records, ['category' => $data['category']], 'déplacée(s)')),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Mise à jour une par une (le journal d'activité garde chaque changement).
     *
     * @param  Collection<int, GalleryPhoto>  $records
     * @param  array<string, mixed>  $values
     */
    private static function bulkUpdate(Collection $records, array $values, string $verb): void
    {
        $records->each(fn (GalleryPhoto $p) => $p->update($values));
        Notification::make()->success()->title($records->count().' photo(s) '.$verb)->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleryPhotos::route('/'),
            'create' => CreateGalleryPhoto::route('/create'),
            'edit' => EditGalleryPhoto::route('/{record}/edit'),
        ];
    }
}
