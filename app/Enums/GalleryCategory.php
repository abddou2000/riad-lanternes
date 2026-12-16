<?php

declare(strict_types=1);

namespace App\Enums;

/** Rubriques de la galerie photo (filtres de la page publique). */
enum GalleryCategory: string
{
    case Patio = 'patio';
    case Rooms = 'chambres';
    case Bathrooms = 'salles-d-eau';
    case Terrace = 'terrasse';
    case Table = 'table';
    case Hammam = 'hammam';
    case Details = 'details';
    case Medina = 'medina';

    public function label(): string
    {
        return match ($this) {
            self::Patio => __('Patio'),
            self::Rooms => __('Chambres'),
            self::Bathrooms => __('Salles d\'eau'),
            self::Terrace => __('Terrasse'),
            self::Table => __('La table'),
            self::Hammam => __('Hammam'),
            self::Details => __('Détails & artisanat'),
            self::Medina => __('Médina'),
        };
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        $o = [];
        foreach (self::cases() as $c) {
            $o[$c->value] = $c->label();
        }

        return $o;
    }
}
