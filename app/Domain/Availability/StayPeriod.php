<?php

declare(strict_types=1);

namespace App\Domain\Availability;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Période de séjour : arrivée incluse, départ exclu.
 * Séjour du 10 au 13 = nuits du 10, 11 et 12.
 */
final readonly class StayPeriod
{
    public const MAX_NIGHTS = 30;

    public CarbonImmutable $checkIn;

    public CarbonImmutable $checkOut;

    public function __construct(CarbonInterface|string $checkIn, CarbonInterface|string $checkOut, int $maxNights = self::MAX_NIGHTS)
    {
        $in = CarbonImmutable::parse($checkIn)->startOfDay();
        $out = CarbonImmutable::parse($checkOut)->startOfDay();

        if ($out->lessThanOrEqualTo($in)) {
            throw new InvalidArgumentException(self::t('La date de départ doit être après la date d\'arrivée.'));
        }
        if ($in->diffInDays($out) > $maxNights) {
            throw new InvalidArgumentException(self::t('La période ne peut pas dépasser :n nuits.', ['n' => $maxNights]));
        }

        $this->checkIn = $in;
        $this->checkOut = $out;
    }

    public static function fromNights(CarbonInterface|string $checkIn, int $nights): self
    {
        $in = CarbonImmutable::parse($checkIn)->startOfDay();

        return new self($in, $in->addDays($nights));
    }

    public function nightsCount(): int
    {
        return (int) $this->checkIn->diffInDays($this->checkOut);
    }

    /** @return list<CarbonImmutable> */
    public function nights(): array
    {
        $out = [];
        for ($d = $this->checkIn; $d->lessThan($this->checkOut); $d = $d->addDay()) {
            $out[] = $d;
        }

        return $out;
    }

    /** @return list<string> dates Y-m-d */
    public function nightDates(): array
    {
        return array_map(fn (CarbonImmutable $d) => $d->toDateString(), $this->nights());
    }

    public function overlaps(self $other): bool
    {
        return $this->checkIn->lessThan($other->checkOut) && $other->checkIn->lessThan($this->checkOut);
    }

    public function equals(self $other): bool
    {
        return $this->checkIn->equalTo($other->checkIn) && $this->checkOut->equalTo($other->checkOut);
    }

    /**
     * Message traduit quand l'application tourne ; texte français brut hors Laravel (tests unitaires purs).
     *
     * @param  array<string, int|string>  $replace
     */
    private static function t(string $key, array $replace = []): string
    {
        if (function_exists('app') && app()->bound('translator')) {
            return (string) __($key, $replace);
        }
        foreach ($replace as $k => $v) {
            $key = str_replace(':'.$k, (string) $v, $key);
        }

        return $key;
    }
}
