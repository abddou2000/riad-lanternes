<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\CreateReview;
use App\Filament\Resources\Reviews\Pages\EditReview;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Support\AdminOnly;
use App\Filament\Support\Fields;
use App\Filament\Support\FrenchLabels;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReviewResource extends Resource
{
    use AdminOnly;
    use FrenchLabels;

    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $modelLabel = 'avis';

    protected static ?string $pluralModelLabel = 'avis';

    protected static string|\UnitEnum|null $navigationGroup = 'Contenu du site';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('author')->label('Auteur')->required()->maxLength(120),
            TextInput::make('origin')->label('Provenance / séjour')->maxLength(120)->placeholder('Lyon, 4 nuits, avril'),
            Textarea::make('body')->label('Avis')->required()->rows(4)->columnSpanFull(),
            Select::make('source')->label('Source')->options(['Google' => 'Google', 'Booking' => 'Booking', 'TripAdvisor' => 'TripAdvisor', 'Airbnb' => 'Airbnb', 'Direct' => 'Direct', 'Exemple' => 'Exemple (à remplacer)']),
            Select::make('rating')->label('Note')->options([5 => '5', 4 => '4', 3 => '3', 2 => '2', 1 => '1']),
            Fields::position(),
            Toggle::make('is_published')->label('Publié'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('position')->reorderable('position')
            ->columns([
                TextColumn::make('author')->label('Auteur')->searchable(),
                TextColumn::make('body')->label('Avis')->limit(70),
                TextColumn::make('source')->label('Source')->badge(),
                IconColumn::make('is_published')->label('Publié')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListReviews::route('/'), 'create' => CreateReview::route('/create'), 'edit' => EditReview::route('/{record}/edit')];
    }
}
