<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use RuntimeException;

/**
 * Erreur métier affichable au client ou à la réception (message en français).
 */
class BookingException extends RuntimeException
{
    public static function unavailable(string $roomName): self
    {
        return new self("La chambre {$roomName} n'est plus disponible pour ces dates.");
    }

    public static function invalidTransition(string $from, string $to): self
    {
        return new self("Impossible de passer une réservation « {$from} » à « {$to} ».");
    }
}
