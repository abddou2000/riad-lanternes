<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings;

use App\Domain\Pricing\Money;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\Pages\CreateBooking;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Support\FrenchLabels;
use App\Models\Booking;
use App\Models\Payment;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Réservations : lecture + actions métier (confirmer, annuler, dates…).
 * Pas d'édition libre des champs : tout passe par les Actions transactionnelles.
 */
class BookingResource extends Resource
{
    use FrenchLabels;

    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $modelLabel = 'réservation';

    protected static ?string $pluralModelLabel = 'réservations';

    protected static string|\UnitEnum|null $navigationGroup = 'Réservations';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function getNavigationBadge(): ?string
    {
        $n = Booking::query()->where('status', BookingStatus::Pending->value)->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function money(int $cents): string
    {
        return Money::mad($cents)->format();
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Section::make('Séjour')->columnSpan(2)->columns(3)->schema([
                    TextEntry::make('reference')->label('Référence')->weight('bold'),
                    TextEntry::make('status')->label('Statut')->badge()->formatStateUsing(fn (BookingStatus $state) => $state->label())->color(fn (BookingStatus $state) => $state->color()),
                    TextEntry::make('source')->label('Source')->formatStateUsing(fn (BookingSource $state) => $state->label()),
                    TextEntry::make('check_in')->label('Arrivée')->date('l d/m/Y'),
                    TextEntry::make('check_out')->label('Départ')->date('l d/m/Y'),
                    TextEntry::make('nights')->label('Nuits')->state(fn (Booking $b) => $b->period()->nightsCount()),
                    TextEntry::make('guests')->label('Personnes')->state(fn (Booking $b) => $b->adults.' adulte(s), '.$b->children.' enfant(s)'),
                    TextEntry::make('arrival_time')->label('Heure d\'arrivée')->placeholder('—'),
                    TextEntry::make('expires_at')->label('Expire le')->dateTime('d/m/Y H:i')->placeholder('—')->color('warning'),
                    TextEntry::make('notes_guest')->label('Demande du client')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('notes_internal')->label('Notes internes')->placeholder('—')->columnSpanFull(),
                ]),
                Section::make('Client')->columnSpan(1)->schema([
                    TextEntry::make('guest.full_name')->label('Nom')->state(fn (Booking $b) => $b->guest->full_name),
                    TextEntry::make('guest.email')->label('E-mail')
                        ->url(fn (Booking $b) => $b->guest->email ? 'mailto:'.$b->guest->email : null),
                    TextEntry::make('guest.phone')->label('Téléphone')
                        ->url(fn (Booking $b) => $b->guest->phone ? 'https://wa.me/'.preg_replace('/\D/', '', $b->guest->phone) : null, true),
                    TextEntry::make('guest.country')->label('Pays')->placeholder('—'),
                ]),
            ]),
            Section::make('Chambres et montant')->columnSpanFull()->schema([
                RepeatableEntry::make('rooms')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('room_name')->label('Chambre'),
                    TextEntry::make('unit.code')->label('Unité'),
                    TextEntry::make('nights')->label('Nuits'),
                    TextEntry::make('subtotal_cents')->label('Sous-total')->formatStateUsing(fn (int $state) => self::money($state)),
                ]),
                RepeatableEntry::make('extras')->label('Options')->columns(4)->visible(fn (Booking $b) => $b->extras->isNotEmpty())->schema([
                    TextEntry::make('label')->label('Option'),
                    TextEntry::make('quantity')->label('Quantité'),
                    TextEntry::make('unit_price_cents')->label('Prix unitaire')->formatStateUsing(fn (int $state) => self::money($state)),
                    TextEntry::make('total_cents')->label('Total')->formatStateUsing(fn (int $state) => self::money($state)),
                ]),
                TextEntry::make('total_cents')->label('Total du séjour')->formatStateUsing(fn (int $state) => self::money($state))->size('lg')->weight('bold'),
            ]),
            Section::make('Paiements en ligne')->columnSpanFull()->visible(fn (Booking $b) => $b->payments()->exists())->schema([
                RepeatableEntry::make('payments')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('created_at')->label('Date')->dateTime('d/m/Y H:i'),
                    TextEntry::make('provider')->label('Prestataire')->formatStateUsing(fn (string $state) => strtoupper($state)),
                    TextEntry::make('amount_cents')->label('Montant')->formatStateUsing(fn ($state, $record) => $record->amount()->format()),
                    TextEntry::make('status')->label('Statut')->badge()->formatStateUsing(fn (string $state) => Payment::STATUSES[$state] ?? $state)
                        ->color(fn (string $state) => match ($state) {
                            'succeeded' => 'success', 'failed' => 'danger', default => 'gray'
                        }),
                ]),
            ]),
            Section::make('Historique')->columnSpanFull()->collapsed()->schema([
                RepeatableEntry::make('history')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('created_at')->label('Date')->dateTime('d/m/Y H:i'),
                    TextEntry::make('to_status')->label('Statut')->formatStateUsing(fn (BookingStatus $state) => $state->label()),
                    TextEntry::make('user.name')->label('Par')->placeholder('Système / client'),
                    TextEntry::make('comment')->label('Commentaire')->placeholder('—'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('check_in')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['guest', 'rooms']))
            ->columns([
                TextColumn::make('reference')->label('Réf.')->searchable()->weight('bold'),
                TextColumn::make('guest.last_name')->label('Client')->state(fn (Booking $b) => $b->guest->full_name)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('guest', fn ($g) => $g->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))),
                TextColumn::make('rooms_list')->label('Chambre(s)')->state(fn (Booking $b) => $b->rooms->pluck('room_name')->implode(', ')),
                TextColumn::make('check_in')->label('Arrivée')->date('d/m/Y')->sortable(),
                TextColumn::make('check_out')->label('Départ')->date('d/m/Y')->sortable(),
                TextColumn::make('total_cents')->label('Total')->formatStateUsing(fn (int $state) => self::money($state))->sortable(),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (BookingStatus $state) => $state->label())->color(fn (BookingStatus $state) => $state->color()),
                TextColumn::make('source')->label('Source')->formatStateUsing(fn (BookingSource $state) => $state->label())->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Créée le')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(BookingStatus::options())->multiple(),
                Filter::make('upcoming')->label('À venir et en cours')->default()
                    ->query(fn (Builder $query) => $query->where('check_out', '>=', today()->toDateString())),
                Filter::make('dates')->label('Période')->schema([
                    DatePicker::make('from')->label('Arrivée à partir du'),
                    DatePicker::make('until')->label('Arrivée jusqu\'au'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($w, $d) => $w->where('check_in', '>=', $d))
                    ->when($data['until'] ?? null, fn ($w, $d) => $w->where('check_in', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookings::route('/'),
            'create' => CreateBooking::route('/create'),
            'view' => ViewBooking::route('/{record}'),
        ];
    }
}
