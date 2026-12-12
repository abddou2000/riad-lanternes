<?php

declare(strict_types=1);

namespace App\Models\Concerns;

/**
 * Champs traduisibles : en anglais, la traduction remplace le texte français si elle existe,
 * sinon on garde le français (jamais de champ vide sur le site).
 * Le modèle déclare : protected array $translatable = ['name', ...];
 */
trait HasTranslations
{
    public const LOCALES = ['en'];

    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(['translations' => 'array']);
        $this->mergeFillable(['translations']);
    }

    public function getAttributeValue($key): mixed
    {
        $value = parent::getAttributeValue($key);
        if (! in_array($key, $this->translatable, true)) {
            return $value;
        }
        $locale = app()->getLocale();
        if ($locale === 'fr' || ! in_array($locale, self::LOCALES, true)) {
            return $value;
        }
        $t = $this->translationsArray()[$locale][$key] ?? null;

        return is_string($t) && trim($t) !== '' ? $t : $value;
    }

    public function translation(string $locale, string $key): ?string
    {
        $t = $this->translationsArray()[$locale][$key] ?? null;

        return is_string($t) && trim($t) !== '' ? $t : null;
    }

    /** @return list<string> */
    public function translatableFields(): array
    {
        return $this->translatable;
    }

    /** @return array<string, array<string, mixed>> */
    private function translationsArray(): array
    {
        $raw = parent::getAttributeValue('translations');

        return is_array($raw) ? $raw : [];
    }
}
