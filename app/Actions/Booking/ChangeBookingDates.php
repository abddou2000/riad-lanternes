<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Domain\Availability\AvailabilityService;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Domain\Pricing\PriceCalculator;
use App\Models\Booking;
use App\Models\BookingRoom;
use App\Models\Room;
use App\Models\RoomNight;
use App\Models\RoomUnit;
use App\Notifications\BookingUpdated;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Modifie les dates : tout ou rien. Garde l'unité si elle est libre, sinon une autre unité de la même chambre.
 * Les prix sont recalculés aux tarifs actuels.
 */
final class ChangeBookingDates
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly PriceCalculator $pricing,
    ) {}

    public function handle(Booking $booking, StayPeriod $period, ?int $userId = null): Booking
    {
        return DB::transaction(function () use ($booking, $period, $userId): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if (! $locked->status->isActive()) {
                throw new BookingException('Seule une réservation en cours peut changer de dates.');
            }
            $old = $locked->period();

            $roomsTotal = 0;
            /** @var BookingRoom $line */
            foreach ($locked->rooms()->with('unit')->get() as $line) {
                RoomNight::query()->where('booking_room_id', $line->id)->delete();

                /** @var Room $room */
                $room = Room::withTrashed()->findOrFail($line->unit->room_id);
                $candidates = $this->availability->freeUnits($room, $period)
                    ->sortBy(fn (RoomUnit $u) => $u->id === $line->room_unit_id ? 0 : 1)->values();

                $placed = false;
                foreach ($candidates as $unit) {
                    try {
                        DB::transaction(function () use ($line, $unit, $period): void {
                            RoomNight::query()->insert(array_map(fn (string $d) => [
                                'room_unit_id' => $unit->id, 'night' => $d, 'booking_room_id' => $line->id,
                                'room_block_id' => null, 'created_at' => now(),
                            ], $period->nightDates()));
                        });
                        $quote = $this->pricing->quote($room, $period);
                        $line->forceFill([
                            'room_unit_id' => $unit->id,
                            'nights' => $quote->nights(),
                            'subtotal_cents' => $quote->total()->cents,
                            'nightly_prices' => $quote->nightlyPrices,
                        ])->save();
                        $roomsTotal += $quote->total()->cents;
                        $placed = true;
                        break;
                    } catch (UniqueConstraintViolationException) {
                        continue;
                    }
                }
                if (! $placed) {
                    throw BookingException::unavailable($line->room_name); // rollback : anciennes nuits restaurées
                }
            }

            $locked->forceFill([
                'check_in' => $period->checkIn,
                'check_out' => $period->checkOut,
                'rooms_total_cents' => $roomsTotal,
                'total_cents' => $roomsTotal + $locked->extras_total_cents,
            ])->save();

            $locked->history()->create([
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'user_id' => $userId,
                'comment' => sprintf('Dates modifiées : %s → %s au lieu de %s → %s',
                    $period->checkIn->format('d/m/Y'), $period->checkOut->format('d/m/Y'),
                    $old->checkIn->format('d/m/Y'), $old->checkOut->format('d/m/Y')),
            ]);

            BookingUpdated::dispatchFor($locked, BookingUpdated::DATES_CHANGED); // envoyé après le commit

            return $locked;
        });
    }
}
