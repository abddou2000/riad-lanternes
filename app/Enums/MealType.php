<?php

declare(strict_types=1);

namespace App\Enums;

enum MealType: string
{
    case Breakfast = 'breakfast';
    case Lunch = 'lunch';
    case Dinner = 'dinner';

    public function label(): string
    {
        return match ($this) {
            self::Breakfast => __('Petit-déjeuner'),
            self::Lunch => __('Déjeuner'),
            self::Dinner => __('Dîner'),
        };
    }

    public function labelAr(): string
    {
        return match ($this) {
            self::Breakfast => 'الفطور',
            self::Lunch => 'الغداء',
            self::Dinner => 'العشاء',
        };
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
