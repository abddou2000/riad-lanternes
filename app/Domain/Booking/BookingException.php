<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use RuntimeException;

/**
 * Erreur métier affichable au client ou à la réception (message traduit avec __()).
 */
class BookingException extends RuntimeException
{
    public static function unavailable(string $roomName): self
    {
        return new self(__('La chambre :room n\'est plus disponible pour ces dates.', ['room' => $roomName]));
    }

    public static function invalidTransition(string $from, string $to): self
    {
        return new self(__('Impossible de passer une réservation « :from » à « :to ».', ['from' => $from, 'to' => $to]));
    }
}
