<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Pages;

use App\Actions\Booking\ChangeBookingDates;
use App\Actions\Booking\TransitionBooking;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

/**
 * @property Booking $record
 */
class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->reloadRecord();
    }

    private function reloadRecord(): void
    {
        $this->record->refresh()->load(['guest', 'rooms.unit', 'extras', 'history.user']);
    }

    private function statusAction(BookingStatus $to, string $label, string $color, Heroicon $icon, bool $comment = false): Action
    {
        return Action::make('to_'.$to->value)
            ->label($label)->color($color)->icon($icon)
            ->visible(fn () => $this->record->status->canTransitionTo($to))
            ->requiresConfirmation()
            ->schema($comment ? [Textarea::make('comment')->label('Motif')->maxLength(500)] : [])
            ->action(function (array $data) use ($to): void {
                try {
                    app(TransitionBooking::class)->handle($this->record, $to, Auth::id(), $data['comment'] ?? null);
                    Notification::make()->title('Réservation : '.$to->label())->success()->send();
                } catch (BookingException $e) {
                    Notification::make()->title('Action impossible')->body($e->getMessage())->danger()->send();
                }
                $this->reloadRecord();
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->statusAction(BookingStatus::Confirmed, 'Confirmer', 'success', Heroicon::OutlinedCheckCircle),
            $this->statusAction(BookingStatus::CheckedIn, 'Client arrivé', 'info', Heroicon::OutlinedArrowRightEndOnRectangle),
            $this->statusAction(BookingStatus::Completed, 'Départ / terminer', 'gray', Heroicon::OutlinedFlag),
            ActionGroup::make([
                Action::make('dates')->label('Modifier les dates')->icon(Heroicon::OutlinedCalendar)
                    ->visible(fn () => $this->record->status->isActive())
                    ->fillForm(fn () => ['check_in' => $this->record->check_in->toDateString(), 'check_out' => $this->record->check_out->toDateString()])
                    ->schema([
                        DatePicker::make('check_in')->label('Arrivée')->required()->native(false)->displayFormat('d/m/Y'),
                        DatePicker::make('check_out')->label('Départ')->required()->native(false)->displayFormat('d/m/Y')->after('check_in'),
                    ])
                    ->action(function (array $data): void {
                        try {
                            app(ChangeBookingDates::class)->handle($this->record, new StayPeriod($data['check_in'], $data['check_out']), Auth::id());
                            Notification::make()->title('Dates modifiées')->body('Le prix a été recalculé aux tarifs actuels.')->success()->send();
                        } catch (BookingException|InvalidArgumentException $e) {
                            Notification::make()->title('Modification impossible')->body($e->getMessage())->danger()->send();
                        }
                        $this->reloadRecord();
                    }),
                Action::make('notes')->label('Notes internes')->icon(Heroicon::OutlinedPencilSquare)
                    ->fillForm(fn () => ['notes_internal' => $this->record->notes_internal])
                    ->schema([Textarea::make('notes_internal')->label('Notes internes')->rows(5)->maxLength(5000)])
                    ->action(function (array $data): void {
                        $this->record->update(['notes_internal' => $data['notes_internal']]);
                        $this->reloadRecord();
                        Notification::make()->title('Notes enregistrées')->success()->send();
                    }),
                $this->statusAction(BookingStatus::NoShow, 'Non présenté', 'danger', Heroicon::OutlinedUserMinus, true),
                $this->statusAction(BookingStatus::Cancelled, 'Annuler', 'danger', Heroicon::OutlinedXCircle, true),
            ])->label('Plus')->button()->color('gray'),
        ];
    }
}
