<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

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

    /**
     * Section « English » : traductions stockées dans translations.en.<champ>. Vide = le site anglais affiche le français.
     *
     * @param  array<string, array{0:string, 1?:string, 2?:int}>  $fields  champ => [libellé, 'text'|'textarea', longueur max]
     */
    public static function english(array $fields, bool $collapsed = true): Section
    {
        return Section::make('English (site /en)')
            ->description('Traduction anglaise. Un champ vide affiche le texte français.')
            ->icon('heroicon-o-language')
            ->collapsible()->collapsed($collapsed)
            ->columns(2)
            ->schema(self::englishFields($fields));
    }

    /**
     * @param  array<string, array{0:string, 1?:string, 2?:int}>  $fields
     * @return list<TextInput|Textarea>
     */
    public static function englishFields(array $fields): array
    {
        $out = [];
        foreach ($fields as $name => $def) {
            [$label, $type, $max] = $def + [1 => 'text', 2 => 255];
            $out[] = $type === 'textarea'
                ? Textarea::make("translations.en.{$name}")->label($label.' (EN)')->rows(3)->maxLength($max)->columnSpanFull()
                : TextInput::make("translations.en.{$name}")->label($label.' (EN)')->maxLength($max);
        }

        return $out;
    }
}
