<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Support\AdminOnly;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Journal d'activité en lecture seule : qui a changé quoi et quand.
 */
class ActivityLogResource extends Resource
{
    use AdminOnly;

    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $modelLabel = 'action';

    protected static ?string $pluralModelLabel = 'journal d\'activité';

    protected static ?string $navigationLabel = 'Journal d\'activité';

    protected static string|\UnitEnum|null $navigationGroup = 'Réglages';

    protected static ?string $slug = 'journal';

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Quand')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Qui')->placeholder('Système / site'),
                TextColumn::make('event')->label('Action')->badge()->formatStateUsing(fn (string $state) => match ($state) {
                    'created' => 'Création', 'updated' => 'Modification', 'deleted' => 'Suppression', default => $state,
                })->color(fn (string $state) => match ($state) {
                    'created' => 'success', 'deleted' => 'danger', default => 'gray',
                }),
                TextColumn::make('subject_type')->label('Élément')->formatStateUsing(fn (string $state, ActivityLog $record) => class_basename($state).' #'.$record->subject_id),
                TextColumn::make('changes')->label('Détail')->wrap()->limit(160)
                    ->state(fn (ActivityLog $record) => collect($record->changes ?? [])->map(fn ($v, $k) => $k.' : '.(is_scalar($v) || $v === null ? var_export($v, true) : json_encode($v, JSON_UNESCAPED_UNICODE)))->implode(' · ')),
            ])
            ->filters([
                SelectFilter::make('event')->label('Action')->options(['created' => 'Création', 'updated' => 'Modification', 'deleted' => 'Suppression']),
                SelectFilter::make('subject_type')->label('Élément')->options(fn () => ActivityLog::query()->distinct()->pluck('subject_type')->mapWithKeys(fn ($t) => [$t => class_basename($t)])->all()),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListActivityLogs::route('/')];
    }
}
