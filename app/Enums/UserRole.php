<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Reception = 'reception';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Reception => 'Réception',
        };
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
