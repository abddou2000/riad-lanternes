<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Réglages du riad (nom, contacts, horaires…), éditables dans l'admin.
 * Lecture en cache, cache vidé à chaque écriture.
 */
final class Settings
{
    private const CACHE_KEY = 'riad.settings';

    /** Valeurs par défaut : « Riad Nouara » est un nom provisoire à remplacer dans l'admin. */
    public const DEFAULTS = [
        'riad_name' => 'Riad Nouara',
        'tagline' => 'Maison d\'hôtes de 7 chambres, médina de Marrakech.',
        'district' => 'Mouassine',
        'city' => 'Marrakech',
        'address' => '14 Derb Lalla Azzouna, Mouassine, Médina, 40000 Marrakech',
        'phone' => '+212 6 00 00 00 00',
        'whatsapp' => '212600000000',
        'email' => 'contact@riad-nouara.ma',
        'reception_hours' => 'Réception 7 h – 23 h',
        'check_in_from' => '14:00',
        'check_out_until' => '11:00',
        'map_lat' => '31.6318',
        'map_lng' => '-7.9918',
        'hero_title' => 'Le soir, on allume',
        'hero_title_em' => 'cent lanternes.',
        'hero_lead' => 'Sept chambres autour d\'un patio à l\'oranger, à 9 minutes à pied de Jemaa el-Fna. Dîner à la bougie, hammam privé, silence.',
        'intro_title' => 'Une maison de 1932,',
        'intro_title_em' => 'restaurée à la main.',
        'intro_text' => 'Tadelakt, cèdre sculpté, zellige taillé par les artisans du quartier.',
        'intro_text_em' => 'Et le soir, la lumière des lanternes sur les murs.',
        'minutes_to_square' => 9,
        'medina_intro' => 'Taxi jusqu\'à Bab Doukkala, Hassan vous attend et porte vos valises jusqu\'à la porte.',
        'pending_hold_hours' => 24,
        'direct_perks' => [
            ['title' => '−10 %', 'text' => 'par rapport au prix affiché sur Booking'],
            ['title' => 'Transfert offert', 'text' => 'aéroport ↔ riad dès 3 nuits'],
            ['title' => 'Annulation gratuite', 'text' => 'jusqu\'à 7 jours avant l\'arrivée'],
            ['title' => 'Réponse en moins de 2 h', 'text' => 'sur WhatsApp, de 7 h à 23 h'],
        ],
        'cancellation_policy' => 'Annulation gratuite jusqu\'à 7 jours avant l\'arrivée.',
        'instagram' => null,
        'facebook' => null,
        'legal_notice' => null,
        'privacy_policy' => null,
    ];

    /** @var array<string,mixed>|null */
    private ?array $loaded = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : ($default ?? (self::DEFAULTS[$key] ?? null));
    }

    public function string(string $key): string
    {
        $v = $this->get($key);

        return is_scalar($v) ? (string) $v : '';
    }

    /** @return array<string,mixed> */
    public function all(): array
    {
        if ($this->loaded === null) {
            /** @var array<string,mixed> $stored */
            $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());
            $this->loaded = array_merge(self::DEFAULTS, $stored);
        }

        return $this->loaded;
    }

    /** @param array<string,mixed> $values */
    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }
}
