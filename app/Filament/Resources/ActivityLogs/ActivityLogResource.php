<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs;

use App\Enums\BookingStatus;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Support\AdminOnly;
use App\Filament\Support\FrenchLabels;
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
    use FrenchLabels;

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
                TextColumn::make('subject_type')->label('Élément')->formatStateUsing(fn (string $state, ActivityLog $record) => self::element($state).' #'.$record->subject_id),
                TextColumn::make('changes')->label('Détail')->wrap()->limit(160)
                    ->state(fn (ActivityLog $record) => self::detail($record)),
            ])
            ->filters([
                SelectFilter::make('event')->label('Action')->options(['created' => 'Création', 'updated' => 'Modification', 'deleted' => 'Suppression']),
                SelectFilter::make('subject_type')->label('Élément')->options(fn () => ActivityLog::query()->distinct()->pluck('subject_type')->mapWithKeys(fn ($t) => [$t => self::element($t)])->all()),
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

    private const ELEMENTS = [
        'Booking' => 'Réservation', 'BookingRoom' => 'Chambre réservée', 'Guest' => 'Client', 'Room' => 'Chambre', 'RoomUnit' => 'Unité',
        'RoomRate' => 'Tarif', 'RoomBlock' => 'Blocage', 'Experience' => 'Expérience', 'ExperienceBooking' => 'Expérience réservée',
        'Menu' => 'Menu', 'MenuSection' => 'Rubrique', 'MenuItem' => 'Plat', 'Place' => 'Lieu', 'Review' => 'Avis', 'Faq' => 'FAQ',
        'Setting' => 'Réglage', 'User' => 'Utilisateur', 'Invoice' => 'Facture', 'Payment' => 'Paiement', 'IcalFeed' => 'Calendrier externe',
    ];

    private const FIELDS = [
        'status' => 'statut', 'check_in' => 'arrivée', 'check_out' => 'départ', 'total_cents' => 'total', 'rooms_total_cents' => 'chambres',
        'extras_total_cents' => 'options', 'adults' => 'adultes', 'children' => 'enfants', 'expires_at' => 'expire le', 'notes_internal' => 'notes internes',
        'base_price_cents' => 'prix de base', 'name' => 'nom', 'is_published' => 'publié', 'email' => 'e-mail', 'phone' => 'téléphone', 'reference' => 'référence',
    ];

    public static function element(string $class): string
    {
        return self::ELEMENTS[class_basename($class)] ?? class_basename($class);
    }

    /** Détail lisible : « statut : En attente → Confirmée · total : 4 200 MAD » */
    public static function detail(ActivityLog $log): string
    {
        $c = $log->changes ?? [];
        $fmt = function (string $k, mixed $v): string {
            if ($v === null || $v === '') {
                return '—';
            }
            if (str_ends_with($k, '_cents') && is_numeric($v)) {
                return number_format(((int) $v) / 100, 0, ',', "\u{202F}").' MAD';
            }
            if (is_bool($v) || ($k === 'is_published')) {
                return $v ? 'oui' : 'non';
            }
            if ($k === 'status' && is_string($v) && ($e = BookingStatus::tryFrom($v)) !== null) {
                return $e->label();
            }
            if (is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)) {
                return "{$m[3]}/{$m[2]}/{$m[1]}";
            }

            return is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
        };
        $label = fn (string $k) => self::FIELDS[$k] ?? str_replace('_', ' ', $k);

        if (isset($c['new']) && is_array($c['new'])) {
            return collect($c['new'])->map(fn ($v, $k) => $label($k).' : '.$fmt($k, $c['old'][$k] ?? null).' → '.$fmt($k, $v))->implode(' · ');
        }

        return collect($c)->only(array_keys(self::FIELDS))->map(fn ($v, $k) => $label($k).' : '.$fmt($k, $v))->implode(' · ');
    }
}
