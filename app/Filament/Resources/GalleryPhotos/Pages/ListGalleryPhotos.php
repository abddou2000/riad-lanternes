<?php

declare(strict_types=1);

namespace App\Filament\Resources\GalleryPhotos\Pages;

use App\Actions\Gallery\AddGalleryPhotos;
use App\Enums\GalleryCategory;
use App\Filament\Resources\GalleryPhotos\GalleryPhotoResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListGalleryPhotos extends ListRecords
{
    protected static string $resource = GalleryPhotoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('bulkUpload')
                ->label('Ajouter plusieurs photos')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Ajouter plusieurs photos à la galerie')
                ->modalSubmitActionLabel('Ajouter à la galerie')
                ->schema([
                    FileUpload::make('photos')
                        ->label('Photos')
                        ->image()
                        ->multiple()
                        ->reorderable()
                        ->required()
                        ->maxFiles(AddGalleryPhotos::MAX_FILES)
                        ->maxSize(12 * 1024)
                        ->disk('local')
                        ->directory('uploads-tmp')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->helperText('Jusqu\'à '.AddGalleryPhotos::MAX_FILES.' photos à la fois (JPG, PNG ou WebP, 12 Mo max chacune). Elles sont ajoutées à la fin de la galerie, dans cet ordre.'),
                    Select::make('category')->label('Rubrique')->options(GalleryCategory::options())->required()->native(false),
                    Toggle::make('is_published')->label('Visibles sur le site tout de suite')->default(true),
                ])
                ->action(function (array $data): void {
                    $n = app(AddGalleryPhotos::class)->handle(
                        (array) $data['photos'],
                        GalleryCategory::from($data['category']),
                        (bool) ($data['is_published'] ?? true),
                    );
                    Notification::make()->success()->title($n.' photo(s) ajoutée(s) à la galerie')->send();
                }),
            CreateAction::make()->label('Ajouter une photo'),
        ];
    }
}
