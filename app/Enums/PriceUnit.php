<?php

declare(strict_types=1);

namespace App\Enums;

enum PriceUnit: string
{
    case PerPerson = 'per_person';
    case PerGroup = 'per_group';
    case PerVehicle = 'per_vehicle';

    public function label(): string
    {
        return match ($this) {
            self::PerPerson => __('/ pers.'),
            self::PerGroup => __('/ groupe'),
            self::PerVehicle => __('/ voiture'),
        };
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return [
            self::PerPerson->value => 'Par personne',
            self::PerGroup->value => 'Par groupe',
            self::PerVehicle->value => 'Par voiture',
        ];
    }
}
