<?php

declare(strict_types=1);

namespace App\Actions\Experiences;

use App\Domain\Booking\BookingException;
use App\Enums\PriceUnit;
use App\Models\Experience;
use App\Models\ExperienceBooking;
use App\Models\Guest;
use App\Notifications\ExperienceBookingNotice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demande de réservation d'une expérience seule. Capacité du jour contrôlée sous verrou (pas de dépassement
 * même si deux personnes valident en même temps). Idempotent (double clic / rechargement).
 */
final class BookExperience
{
    public const MAX_DAYS_AHEAD = 365;

    /**
     * @param  array{first_name:string, last_name:string, email:string, phone:string, country?:string|null, locale?:string}  $guest
     */
    public function handle(Experience $experience, CarbonImmutable $date, int $people, array $guest, string $idempotencyKey, ?string $timeSlot = null, ?string $notes = null): ExperienceBooking
    {
        if ($existing = ExperienceBooking::query()->where('idempotency_key', $idempotencyKey)->first()) {
            return $existing;
        }

        $booking = DB::transaction(function () use ($experience, $date, $people, $guest, $idempotencyKey, $timeSlot, $notes): ExperienceBooking {
            /** @var Experience $x */
            $x = Experience::query()->lockForUpdate()->findOrFail($experience->id); // sérialise les demandes de cette expérience

            if (! $x->is_published || ! $x->is_bookable_alone) {
                throw new BookingException(__('Cette expérience ne se réserve pas seule.'));
            }
            if ($date->lessThan(CarbonImmutable::tomorrow())) {
                throw new BookingException(__('Choisissez une date à partir de demain.'));
            }
            if ($date->greaterThan(CarbonImmutable::today()->addDays(self::MAX_DAYS_AHEAD))) {
                throw new BookingException(__('Les réservations sont ouvertes :n mois à l\'avance.', ['n' => 12]));
            }
            if ($people < 1 || ($x->max_people !== null && $people > $x->max_people)) {
                throw new BookingException(__('Jusqu\'à :n personnes.', ['n' => $x->max_people ?? 1]));
            }
            if ($x->daily_capacity !== null) {
                $taken = (int) ExperienceBooking::query()->where('experience_id', $x->id)->whereDate('date', $date->toDateString())
                    ->whereIn('status', ExperienceBooking::ACTIVE)->sum('people');
                if ($taken + $people > $x->daily_capacity) {
                    throw new BookingException(__('Plus assez de places ce jour-là (:n restantes).', ['n' => max(0, $x->daily_capacity - $taken)]));
                }
            }

            $unit = $x->price_unit;
            $total = $unit === PriceUnit::PerPerson ? $x->price_cents * $people : $x->price_cents;

            $g = Guest::query()->create([
                'first_name' => $guest['first_name'], 'last_name' => $guest['last_name'], 'email' => mb_strtolower($guest['email']),
                'phone' => $guest['phone'], 'country' => $guest['country'] ?? null, 'locale' => $guest['locale'] ?? app()->getLocale(),
            ]);

            $b = new ExperienceBooking;
            $b->forceFill([
                'reference' => $this->reference(), 'experience_id' => $x->id, 'guest_id' => $g->id, 'date' => $date, 'time_slot' => $timeSlot,
                'people' => $people, 'label' => $x->getRawOriginal('title'), 'unit_price_cents' => $x->price_cents, 'price_unit' => $unit->value,
                'total_cents' => $total, 'status' => 'pending', 'notes_guest' => $notes,
                'public_token' => Str::random(48), 'idempotency_key' => $idempotencyKey,
            ])->save();

            ExperienceBookingNotice::dispatchReceived($b); // après commit

            return $b;
        });

        return $booking;
    }

    private function reference(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $ref = 'EXP-';
            for ($i = 0; $i < 6; $i++) {
                $ref .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (ExperienceBooking::query()->where('reference', $ref)->exists());

        return $ref;
    }
}
