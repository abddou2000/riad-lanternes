<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Availability\StayPeriod;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;

/**
 * Données d'entrée d'une réservation (site ou réception).
 */
final readonly class BookingRequest
{
    /**
     * @param  list<int>  $roomIds  une entrée par chambre demandée (ex. [3, 3] = deux unités de la chambre 3)
     * @param  array{first_name:string,last_name:string,email:string,phone?:string|null,country?:string|null,locale?:string|null}  $guest
     * @param  list<array{experience_id:int,quantity:int,date?:string|null}>  $extras
     */
    public function __construct(
        public StayPeriod $period,
        public int $adults,
        public int $children,
        public array $roomIds,
        public array $guest,
        public array $extras = [],
        public BookingSource $source = BookingSource::Website,
        public BookingStatus $initialStatus = BookingStatus::Pending,
        public ?string $idempotencyKey = null,
        public ?string $notesGuest = null,
        public ?string $arrivalTime = null,
        public ?int $createdBy = null,
    ) {}
}
