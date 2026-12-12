<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Pages;

use App\Actions\Booking\CreateBooking as CreateBookingAction;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingRequest;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Experience;
use App\Models\Room;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Réservation saisie par la réception (téléphone, WhatsApp, sur place).
 * Même moteur que le site : mêmes contrôles de disponibilité et de capacité.
 */
class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    protected static ?string $title = 'Nouvelle réservation';

    public string $idempotencyKey = '';

    public function mount(): void
    {
        parent::mount();
        $this->idempotencyKey = (string) Str::uuid();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Séjour')->columns(4)->schema([
                DatePicker::make('check_in')->label('Arrivée')->required()->native(false)->displayFormat('d/m/Y')->minDate(today()->subDays(1)),
                DatePicker::make('check_out')->label('Départ')->required()->native(false)->displayFormat('d/m/Y')->after('check_in'),
                TextInput::make('adults')->label('Adultes')->numeric()->integer()->minValue(1)->maxValue(30)->default(2)->required(),
                TextInput::make('children')->label('Enfants')->numeric()->integer()->minValue(0)->maxValue(30)->default(0)->required(),
                Select::make('room_ids')->label('Chambre(s)')->multiple()->required()->columnSpan(2)
                    ->options(fn () => Room::query()->orderBy('position')->pluck('name', 'id'))
                    ->helperText('Pour deux unités du même type, créez deux réservations ou ajoutez la chambre deux fois via le site.'),
                Select::make('source')->label('Source')->options(BookingSource::options())->default(BookingSource::Phone->value)->required(),
                Select::make('status')->label('Statut initial')->options([
                    BookingStatus::Confirmed->value => 'Confirmée',
                    BookingStatus::Pending->value => 'En attente',
                ])->default(BookingStatus::Confirmed->value)->required(),
            ]),
            Section::make('Client')->columns(3)->schema([
                TextInput::make('first_name')->label('Prénom')->required()->maxLength(80),
                TextInput::make('last_name')->label('Nom')->required()->maxLength(80),
                TextInput::make('email')->label('E-mail')->email()->required()->maxLength(190),
                TextInput::make('phone')->label('Téléphone')->tel()->maxLength(40),
                TextInput::make('country')->label('Pays (code)')->length(2)->placeholder('FR'),
                Textarea::make('notes')->label('Demande du client')->rows(2)->columnSpanFull(),
            ]),
            Section::make('Options')->collapsed()->schema([
                Repeater::make('extras')->label('')->defaultItems(0)->columns(3)->addActionLabel('Ajouter une option')->schema([
                    Select::make('experience_id')->label('Expérience')->required()
                        ->options(fn () => Experience::query()->published()->where('is_bookable_as_extra', true)->pluck('title', 'id')),
                    TextInput::make('quantity')->label('Personnes')->numeric()->integer()->minValue(1)->default(1)->required(),
                    DatePicker::make('date')->label('Date'),
                ]),
            ]),
        ]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(CreateBookingAction::class)->handle(new BookingRequest(
                period: new StayPeriod($data['check_in'], $data['check_out']),
                adults: (int) $data['adults'],
                children: (int) $data['children'],
                roomIds: array_map('intval', $data['room_ids']),
                guest: [
                    'first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'email' => $data['email'],
                    'phone' => $data['phone'] ?? null, 'country' => $data['country'] ?? null,
                ],
                extras: array_values(array_map(fn (array $x) => [
                    'experience_id' => (int) $x['experience_id'], 'quantity' => (int) $x['quantity'], 'date' => $x['date'] ?? null,
                ], $data['extras'] ?? [])),
                source: BookingSource::from($data['source']),
                initialStatus: BookingStatus::from($data['status']),
                idempotencyKey: $this->idempotencyKey,
                notesGuest: $data['notes'] ?? null,
                createdBy: Auth::id(),
            ));
        } catch (BookingException|InvalidArgumentException $e) {
            Notification::make()->title('Réservation impossible')->body($e->getMessage())->danger()->persistent()->send();
            throw new Halt;
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
