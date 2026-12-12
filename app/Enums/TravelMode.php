<?php

declare(strict_types=1);

namespace App\Enums;

enum TravelMode: string
{
    case Walk = 'walk';
    case Taxi = 'taxi';

    public function label(): string
    {
        return match ($this) {
            self::Walk => __('à pied'),
            self::Taxi => __('en taxi'),
        };
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return [self::Walk->value => 'À pied', self::Taxi->value => 'En taxi'];
    }
}
