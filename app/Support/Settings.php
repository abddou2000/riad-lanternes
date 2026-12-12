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
        // Facturation (Maroc)
        'legal_name' => null,
        'legal_ice' => null,
        'legal_if' => null,
        'legal_rc' => null,
        'legal_tp' => null,
        'vat_rate' => 10,
        // Paiement en ligne : none | cmi | stripe (les clés sont dans .env)
        'payment_provider' => 'none',
        'deposit_percent' => 30,

        // Version anglaise (clé_en) : vide = on affiche le français.
        'tagline_en' => 'A 7-room guesthouse in the Marrakech medina.',
        'reception_hours_en' => 'Reception 7 am – 11 pm',
        'hero_title_en' => 'At dusk, we light',
        'hero_title_em_en' => 'a hundred lanterns.',
        'hero_lead_en' => 'Seven rooms around an orange-tree patio, a 9-minute walk from Jemaa el-Fna. Candlelit dinners, a private hammam, silence.',
        'intro_title_en' => 'A house from 1932,',
        'intro_title_em_en' => 'restored by hand.',
        'intro_text_en' => 'Tadelakt, carved cedar, zellige cut by the craftsmen of the neighbourhood.',
        'intro_text_em_en' => 'And at night, lantern light on the walls.',
        'medina_intro_en' => 'Take a taxi to Bab Doukkala: Hassan meets you and carries your bags to the door.',
        'direct_perks_en' => [
            ['title' => '−10%', 'text' => 'compared with the price shown on Booking'],
            ['title' => 'Free transfer', 'text' => 'airport ↔ riad from 3 nights'],
            ['title' => 'Free cancellation', 'text' => 'up to 7 days before arrival'],
            ['title' => 'Reply within 2 hours', 'text' => 'on WhatsApp, 7 am to 11 pm'],
        ],
        'cancellation_policy_en' => 'Free cancellation up to 7 days before arrival.',
        'legal_notice_en' => null,
        'privacy_policy_en' => null,
    ];

    /** Réglages qui ont une version anglaise (« clé_en »). */
    public const TRANSLATABLE = [
        'tagline', 'reception_hours', 'hero_title', 'hero_title_em', 'hero_lead', 'intro_title', 'intro_title_em',
        'intro_text', 'intro_text_em', 'medina_intro', 'direct_perks', 'cancellation_policy', 'legal_notice', 'privacy_policy',
    ];

    /** @var array<string,mixed>|null */
    private ?array $loaded = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        $locale = app()->getLocale();
        if ($locale !== 'fr' && in_array($key, self::TRANSLATABLE, true)) {
            $t = $all[$key.'_'.$locale] ?? null;
            if ($t !== null && $t !== '' && $t !== []) {
                return $t;
            }
        }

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
