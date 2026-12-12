<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rooms\RelationManagers;

use App\Domain\Pricing\Money;
use App\Filament\Support\Fields;
use App\Models\RoomRate;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RatesRelationManager extends RelationManager
{
    protected static string $relationship = 'rates';

    protected static ?string $title = 'Tarifs saisonniers';

    protected static ?string $modelLabel = 'tarif';

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('label')->label('Nom de la période')->maxLength(80)->placeholder('Haute saison')->columnSpanFull(),
            DatePicker::make('starts_on')->label('Du (inclus)')->required()->native(false)->displayFormat('d/m/Y'),
            DatePicker::make('ends_on')->label('Au (exclu)')->required()->native(false)->displayFormat('d/m/Y')->after('starts_on')
                ->rules([fn (Get $get, ?RoomRate $record) => function (string $attribute, $value, \Closure $fail) use ($get, $record): void {
                    $overlap = RoomRate::query()->where('room_id', $this->getOwnerRecord()->getKey())
                        ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                        ->where('starts_on', '<', $value)->where('ends_on', '>', $get('starts_on'))->exists();
                    if ($overlap) {
                        $fail('Cette période chevauche un autre tarif de la même chambre.');
                    }
                }]),
            Fields::money('price_cents', 'Prix / nuit'),
            TextInput::make('min_nights')->label('Nuits minimum')->numeric()->integer()->minValue(1)->maxValue(30)->default(1)->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_on')
            ->columns([
                TextColumn::make('label')->label('Période'),
                TextColumn::make('starts_on')->label('Du')->date('d/m/Y'),
                TextColumn::make('ends_on')->label('Au (exclu)')->date('d/m/Y'),
                TextColumn::make('price_cents')->label('Prix / nuit')->formatStateUsing(fn (int $state) => Money::mad($state)->format()),
                TextColumn::make('min_nights')->label('Min. nuits'),
            ])
            ->headerActions([CreateAction::make()->label('Ajouter un tarif')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
