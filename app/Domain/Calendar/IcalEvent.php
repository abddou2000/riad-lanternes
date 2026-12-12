<?php

declare(strict_types=1);

namespace App\Domain\Calendar;

use Carbon\CarbonImmutable;

final readonly class IcalEvent
{
    public function __construct(
        public string $uid,
        public CarbonImmutable $start, // première nuit
        public CarbonImmutable $end,   // jour de départ (exclu)
        public string $summary = '',
    ) {}
}
