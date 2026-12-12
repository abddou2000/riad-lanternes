<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Domain\Availability\AvailabilityService;
use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingRequest;
use App\Domain\Pricing\PriceCalculator;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PriceUnit;
use App\Models\Booking;
use App\Models\BookingRoom;
use App\Models\Experience;
use App\Models\Guest;
use App\Models\Room;
use App\Models\RoomNight;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crée une réservation en une seule transaction :
 * client → réservation → lignes chambres → nuits (room_nights).
 * Si une nuit est déjà prise (index unique), on essaie l'unité suivante de la même chambre ;
 * s'il n'en reste aucune, rollback complet et BookingException.
 */
final class CreateBooking
{
    public const MAX_MONTHS_AHEAD = 18;

    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly PriceCalculator $pricing,
        private readonly Settings $settings,
    ) {}

    public function handle(BookingRequest $req): Booking
    {
        if ($req->idempotencyKey !== null) {
            $existing = Booking::query()->where('idempotency_key', $req->idempotencyKey)->first();
            if ($existing !== null) {
                return $existing; // double clic / renvoi du formulaire : même réservation
            }
        }

        $this->assertRules($req);

        /** @var array<int, Room> $rooms */
        $rooms = Room::query()->whereIn('id', array_unique($req->roomIds))->get()->keyBy('id')->all();

        try {
            return DB::transaction(function () use ($req, $rooms): Booking {
                $guest = $this->upsertGuest($req);

                $booking = Booking::query()->create([
                    'reference' => $this->newReference(),
                    'guest_id' => $guest->id,
                    'status' => $req->initialStatus,
                    'check_in' => $req->period->checkIn,
                    'check_out' => $req->period->checkOut,
                    'adults' => $req->adults,
                    'children' => $req->children,
                    'rooms_total_cents' => 0,
                    'extras_total_cents' => 0,
                    'total_cents' => 0,
                    'currency' => 'MAD',
                    'source' => $req->source,
                    'arrival_time' => $req->arrivalTime,
                    'notes_guest' => $req->notesGuest,
                    'expires_at' => $req->initialStatus === BookingStatus::Pending
                        ? CarbonImmutable::now()->addHours((int) $this->settings->get('pending_hold_hours', 24))
                        : null,
                    'idempotency_key' => $req->idempotencyKey,
                    'public_token' => Str::random(48),
                    'created_by' => $req->createdBy,
                ]);

                $roomsTotal = 0;
                $usedUnitIds = [];
                foreach ($req->roomIds as $roomId) {
                    $room = $rooms[$roomId];
                    $line = $this->reserveOneUnit($booking, $room, $req, $usedUnitIds);
                    $usedUnitIds[] = $line->room_unit_id;
                    $roomsTotal += $line->subtotal_cents;
                }

                $extrasTotal = $this->addExtras($booking, $req);

                $booking->forceFill([
                    'rooms_total_cents' => $roomsTotal,
                    'extras_total_cents' => $extrasTotal,
                    'total_cents' => $roomsTotal + $extrasTotal,
                ])->save();

                $booking->history()->create([
                    'from_status' => null,
                    'to_status' => $req->initialStatus,
                    'user_id' => $req->createdBy,
                    'comment' => 'Création ('.$req->source->label().')',
                ]);

                return $booking;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $e) {
            // Collision sur reference / idempotency_key après 3 tentatives : on relit la réservation existante si possible.
            if ($req->idempotencyKey !== null && ($b = Booking::query()->where('idempotency_key', $req->idempotencyKey)->first())) {
                return $b;
            }
            throw $e;
        }
    }

    /**
     * Essaie chaque unité libre (la moins utilisée d'abord) dans un savepoint.
     *
     * @param  list<int>  $exclude
     */
    private function reserveOneUnit(Booking $booking, Room $room, BookingRequest $req, array $exclude): BookingRoom
    {
        $quote = $this->pricing->quote($room, $req->period);
        $candidates = $this->availability->freeUnits($room, $req->period)->reject(fn ($u) => in_array($u->id, $exclude, true));

        foreach ($candidates as $unit) {
            try {
                return DB::transaction(function () use ($booking, $room, $unit, $quote, $req): BookingRoom {
                    $line = $booking->rooms()->create([
                        'room_unit_id' => $unit->id,
                        'room_name' => $room->name,
                        'nights' => $quote->nights(),
                        'subtotal_cents' => $quote->total()->cents,
                        'nightly_prices' => $quote->nightlyPrices,
                    ]);
                    $now = now();
                    RoomNight::query()->insert(array_map(fn (string $d) => [
                        'room_unit_id' => $unit->id,
                        'night' => $d,
                        'booking_room_id' => $line->id,
                        'room_block_id' => null,
                        'created_at' => $now,
                    ], $req->period->nightDates()));

                    return $line;
                });
            } catch (UniqueConstraintViolationException) {
                continue; // un autre client a pris cette unité entre-temps : unité suivante
            }
        }

        throw BookingException::unavailable($room->name);
    }

    private function addExtras(Booking $booking, BookingRequest $req): int
    {
        $total = 0;
        foreach ($req->extras as $x) {
            $exp = Experience::query()->published()->where('is_bookable_as_extra', true)->find($x['experience_id']);
            if ($exp === null) {
                throw new BookingException(__('Cette option n\'est plus proposée.'));
            }
            $qty = $exp->price_unit === PriceUnit::PerPerson ? max(1, (int) $x['quantity']) : 1;
            $line = $exp->price_cents * $qty;
            $booking->extras()->create([
                'experience_id' => $exp->id,
                'label' => $exp->title,
                'quantity' => $qty,
                'unit_price_cents' => $exp->price_cents,
                'total_cents' => $line,
                'date' => $x['date'] ?? null,
            ]);
            $total += $line;
        }

        return $total;
    }

    private function assertRules(BookingRequest $req): void
    {
        if ($req->roomIds === []) {
            throw new BookingException(__('Choisissez au moins une chambre.'));
        }
        if ($req->adults < 1) {
            throw new BookingException(__('Au moins un adulte est requis.'));
        }
        $today = CarbonImmutable::today();
        if ($req->source === BookingSource::Website && $req->period->checkIn->lessThan($today)) {
            throw new BookingException(__('La date d\'arrivée est déjà passée.'));
        }
        if ($req->period->checkIn->greaterThan($today->addMonths(self::MAX_MONTHS_AHEAD))) {
            throw new BookingException(__('Les réservations sont ouvertes :n mois à l\'avance.', ['n' => self::MAX_MONTHS_AHEAD]));
        }

        $rooms = Room::query()->whereIn('id', array_unique($req->roomIds))->get()->keyBy('id');
        $capAdults = 0;
        $capGuests = 0;
        foreach ($req->roomIds as $id) {
            $room = $rooms->get($id);
            if ($room === null || ($req->source === BookingSource::Website && ! $room->is_published)) {
                throw new BookingException(__('Cette chambre n\'est pas réservable.'));
            }
            $capAdults += $room->max_adults;
            $capGuests += $room->max_guests;
            $quote = $this->pricing->quote($room, $req->period);
            if ($req->period->nightsCount() < $quote->minNights) {
                throw new BookingException(__('La chambre :room demande au moins :n nuits à ces dates.', ['room' => $room->name, 'n' => $quote->minNights]));
            }
        }
        if ($req->adults > $capAdults || $req->adults + $req->children > $capGuests) {
            throw new BookingException(__('Le nombre de personnes dépasse la capacité des chambres choisies.'));
        }
    }

    private function upsertGuest(BookingRequest $req): Guest
    {
        $g = $req->guest;

        return Guest::query()->create([
            'first_name' => trim($g['first_name']),
            'last_name' => trim($g['last_name']),
            'email' => mb_strtolower(trim($g['email'])),
            'phone' => $g['phone'] ?? null,
            'country' => isset($g['country']) ? strtoupper((string) $g['country']) : null,
            'locale' => $g['locale'] ?? 'fr',
        ]);
    }

    private function newReference(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // sans 0/O, 1/I/L
        do {
            $ref = 'LNT-';
            for ($i = 0; $i < 6; $i++) {
                $ref .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Booking::query()->where('reference', $ref)->exists());

        return $ref;
    }
}
