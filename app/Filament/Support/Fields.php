<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;

/**
 * Champs réutilisés dans l'admin.
 */
final class Fields
{
    /** Saisie en MAD, stockage en centimes (entier). */
    public static function money(string $name, string $label, bool $required = true): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->numeric()
            ->minValue($required ? 1 : 0)
            ->step('0.01')
            ->suffix('MAD')
            ->required($required)
            ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
            ->dehydrateStateUsing(fn ($state) => ($state === null || $state === '') ? null : (int) round(((float) $state) * 100));
    }

    public static function position(): TextInput
    {
        return TextInput::make('position')->label('Ordre d\'affichage')->numeric()->integer()->minValue(0)->default(0)->required();
    }
}
