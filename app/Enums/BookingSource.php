<?php

declare(strict_types=1);

namespace App\Enums;

enum BookingSource: string
{
    case Website = 'website';
    case Phone = 'phone';
    case Whatsapp = 'whatsapp';
    case WalkIn = 'walk_in';
    case Ota = 'ota';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'Site web',
            self::Phone => 'Téléphone',
            self::Whatsapp => 'WhatsApp',
            self::WalkIn => 'Sur place',
            self::Ota => 'Booking / Airbnb',
        };
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
