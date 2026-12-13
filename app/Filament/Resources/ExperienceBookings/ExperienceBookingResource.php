<?php

declare(strict_types=1);

namespace App\Filament\Resources\ExperienceBookings;

use App\Actions\Experiences\SetExperienceBookingStatus;
use App\Domain\Booking\BookingException;
use App\Filament\Resources\ExperienceBookings\Pages\ListExperienceBookings;
use App\Filament\Support\FrenchLabels;
use App\Filament\Support\ReceptionCannotDelete;
use App\Models\ExperienceBooking;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Demandes d'expériences seules (sans séjour) : confirmer / annuler / terminer.
 */
class ExperienceBookingResource extends Resource
{
    use FrenchLabels, ReceptionCannotDelete;

    protected static ?string $model = ExperienceBooking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $modelLabel = 'réservation d\'expérience';

    protected static ?string $pluralModelLabel = 'expériences réservées';

    protected static ?string $navigationLabel = 'Expériences réservées';

    protected static string|\UnitEnum|null $navigationGroup = 'Réservations';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $n = ExperienceBooking::query()->where('status', 'pending')->count();

        return $n > 0 ? (string) $n : null;
    }

    private static function statusAction(string $to, string $label, string $color, Heroicon $icon): Action
    {
        return Action::make('to_'.$to)->label($label)->color($color)->icon($icon)->requiresConfirmation()
            ->visible(fn (ExperienceBooking $record) => match ($record->status) {
                'pending' => in_array($to, ['confirmed', 'cancelled'], true),
                'confirmed' => in_array($to, ['completed', 'cancelled'], true),
                default => false,
            })
            ->action(function (ExperienceBooking $record) use ($to): void {
                try {
                    app(SetExperienceBookingStatus::class)->handle($record, $to);
                    Notification::make()->title(ExperienceBooking::STATUSES[$to])->success()->send();
                } catch (BookingException $e) {
                    Notification::make()->title('Action impossible')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('guest'))
            ->defaultSort('date')
            ->columns([
                TextColumn::make('reference')->label('Référence')->searchable(),
                TextColumn::make('date')->label('Date')->date('D d/m/Y')->sortable()->description(fn (ExperienceBooking $r) => $r->time_slot),
                TextColumn::make('label')->label('Expérience'),
                TextColumn::make('people')->label('Pers.'),
                TextColumn::make('guest.last_name')->label('Client')->searchable()
                    ->description(fn (ExperienceBooking $r) => $r->guest->email.' · '.$r->guest->phone),
                TextColumn::make('total_cents')->label('Total')->formatStateUsing(fn (ExperienceBooking $r) => $r->total()->format()),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state) => ExperienceBooking::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'pending' => 'warning', 'confirmed' => 'success', 'cancelled' => 'danger', default => 'gray'
                    }),
                TextColumn::make('notes_guest')->label('Demande')->limit(40)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(ExperienceBooking::STATUSES),
                Filter::make('upcoming')->label('À venir')->default()->query(fn ($query) => $query->whereDate('date', '>=', today())),
            ])
            ->recordActions([
                self::statusAction('confirmed', 'Confirmer', 'success', Heroicon::OutlinedCheckCircle),
                self::statusAction('completed', 'Terminée', 'gray', Heroicon::OutlinedFlag),
                self::statusAction('cancelled', 'Annuler', 'danger', Heroicon::OutlinedXCircle),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListExperienceBookings::route('/')];
    }
}
