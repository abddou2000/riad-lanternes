<?php

declare(strict_types=1);

namespace App\Filament\Support;

/**
 * Titres de l'admin en français correct : « Blocages de chambres », « Modifier chambre »
 * (Filament met une majuscule à chaque mot par défaut : « Blocages De Chambres »).
 */
trait FrenchLabels
{
    public static function getTitleCaseModelLabel(): string
    {
        return static::getModelLabel();
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return mb_strtoupper(mb_substr(static::getPluralModelLabel(), 0, 1)).mb_substr(static::getPluralModelLabel(), 1);
    }
}
