<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Machine à états des réservations.
 * Règle de cohérence : les statuts qui "occupent" (holdsNights) possèdent des lignes room_nights ;
 * les autres n'en possèdent pas. Toute transition passe par App\Actions\Booking\TransitionBooking.
 */
enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case NoShow = 'no_show';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled, self::Expired],
            self::Confirmed => [self::CheckedIn, self::Cancelled, self::NoShow],
            self::CheckedIn => [self::Completed],
            self::Completed, self::Cancelled, self::Expired, self::NoShow => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** Le séjour bloque-t-il des nuits (room_nights) dans ce statut ? */
    public function holdsNights(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::CheckedIn, self::Completed], true);
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::CheckedIn], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('En attente'),
            self::Confirmed => __('Confirmée'),
            self::CheckedIn => __('Arrivé'),
            self::Completed => __('Terminée'),
            self::Cancelled => __('Annulée'),
            self::Expired => __('Expirée'),
            self::NoShow => __('Non présenté'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'success',
            self::CheckedIn => 'info',
            self::Completed => 'gray',
            self::Cancelled, self::Expired, self::NoShow => 'danger',
        };
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
