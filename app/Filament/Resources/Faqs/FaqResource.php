<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs;

use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Support\AdminOnly;
use App\Filament\Support\Fields;
use App\Filament\Support\FrenchLabels;
use App\Models\Faq;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FaqResource extends Resource
{
    use AdminOnly;
    use FrenchLabels;

    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?string $modelLabel = 'question';

    protected static ?string $pluralModelLabel = 'FAQ';

    protected static string|\UnitEnum|null $navigationGroup = 'Contenu du site';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('question')->label('Question')->required()->maxLength(255),
            Textarea::make('answer')->label('Réponse')->required()->rows(4),
            Fields::english(['question' => ['Question', 'text', 255], 'answer' => ['Réponse', 'textarea', 5000]]),
            Fields::position(),
            Toggle::make('is_published')->label('Publiée')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('position')->reorderable('position')
            ->columns([
                TextColumn::make('question')->label('Question')->searchable()->wrap(),
                IconColumn::make('is_published')->label('Publiée')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListFaqs::route('/'), 'create' => CreateFaq::route('/create'), 'edit' => EditFaq::route('/{record}/edit')];
    }
}
