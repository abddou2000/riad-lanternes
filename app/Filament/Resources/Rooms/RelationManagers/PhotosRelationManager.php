<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rooms\RelationManagers;

use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Photos de la chambre : glisser-déposer pour l'ordre (la première est la photo principale).
 */
class PhotosRelationManager extends RelationManager
{
    protected static string $relationship = 'media';

    protected static ?string $title = 'Photos';

    protected static ?string $modelLabel = 'photo';

    public function table(Table $table): Table
    {
        return $table
            ->description('La première photo est la photo principale. Glissez pour changer l\'ordre. Ajoutez des photos depuis le formulaire ci-dessus.')
            ->modifyQueryUsing(fn ($query) => $query->where('collection_name', 'photos'))
            ->reorderable('order_column')
            ->defaultSort('order_column')
            ->columns([
                ImageColumn::make('preview')->label('')->state(fn (Media $m) => $m->hasGeneratedConversion('s') ? $m->getUrl('s') : $m->getUrl())->imageHeight(80),
                TextColumn::make('file_name')->label('Fichier'),
                TextColumn::make('size')->label('Taille')->formatStateUsing(fn (int $state) => number_format($state / 1024, 0, ',', ' ').' Ko'),
            ])
            ->recordActions([DeleteAction::make()]);
    }
}
