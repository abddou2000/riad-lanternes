<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Experience;
use App\Models\Faq;
use App\Models\Menu;
use App\Models\Place;
use App\Models\Review;
use App\Models\Room;
use Illuminate\Database\Seeder;

/**
 * Contenu de départ = contenu du thème « 02 Lanternes ».
 * Tout est modifiable ensuite dans l'admin. Noms et prix à confirmer avec le client.
 */
class RiadContentSeeder extends Seeder
{
    private const IMG = 'images/lanternes/';

    public function run(): void
    {
        $this->amenities();
        $this->rooms();
        $this->experiences();
        $this->menus();
        $this->places();
        $this->reviews();
        $this->faqs();
    }

    private function amenities(): void
    {
        foreach (['Climatisation réversible', 'Chauffage', 'Wi-Fi', 'Salle d\'eau privée', 'Baignoire en tadelakt', 'Terrasse privée', 'Cheminée', 'Coffre-fort', 'Sèche-cheveux', 'Linge de hammam'] as $i => $n) {
            Amenity::query()->firstOrCreate(['name' => $n], ['position' => $i]);
        }
    }

    private function rooms(): void
    {
        $rooms = [
            ['nouara', 'Nouara', 'نوارة', 'Suite terrasse', 38, 'lit 180', 2, 1, 3, 2600, 'Terrasse privée face à l\'atlas, salon.', 'Suite Nouara ouverte sur sa terrasse privée, citronnier et jasmin', '50% 50%', ['suite', 'r-nouara', 'r-nouara2'], [0, 1, 2, 3, 5, 7]],
            ['rommane', 'Rommane', 'رمان', 'Chambre supérieure', 28, 'lit 180', 2, 1, 3, 1900, 'Baignoire en tadelakt, petit salon.', 'Chambre Rommane : tête de lit sculptée rouge grenade, fenêtre sur le patio', '50% 50%', ['rommane', 'r-rommane', 'r-sdb'], [0, 1, 2, 3, 4, 7]],
            ['yasmine', 'Yasmine', 'ياسمين', 'Chambre familiale', 34, 'lit 160 + 2 lits 90', 4, 2, 4, 2200, 'Deux pièces, jusqu\'à 4 personnes.', 'Chambre Yasmine : salon, portes peintes et baignoire en tadelakt', '50% 50%', ['familiale', 'r-yasmine'], [0, 1, 2, 3, 4]],
            ['zitoun', 'Zitoun', 'زيتون', 'Chambre double', 22, 'lit 160', 2, 0, 2, 1400, 'Ouvre sur le patio et l\'oranger.', 'Le patio du riad : oranger, fontaine en zellige et arcs en stuc', '50% 60%', ['patio', 'r-zitoun'], [0, 1, 2, 3]],
            ['kharroub', 'Kharroub', 'خروب', 'Chambre double', 24, 'lit 160 ou 2 lits 90', 2, 0, 2, 1500, 'Cheminée, plafond en cèdre.', 'Chambre Kharroub : tadelakt sable, plafond en cèdre et moucharabieh', '30% 50%', ['chambre', 'r-kharroub'], [0, 1, 2, 3, 6]],
            ['nakhla', 'Nakhla', 'نخلة', 'Chambre double', 20, 'lit 160', 2, 0, 2, 1400, 'Galerie à moucharabieh.', 'Chambre Nakhla : tadelakt sable et galerie à moucharabieh', '85% 50%', ['chambre', 'r-arc'], [0, 1, 2, 3]],
            ['louz', 'Louz', 'لوز', 'Chambre double', 21, 'lit 160', 2, 0, 2, 1400, 'Douche en tadelakt, calme absolu.', 'Salle d\'eau en zellige vert et tadelakt, robinetterie en laiton', '50% 50%', ['douche', 'r-douche'], [0, 1, 2, 3]],
        ];
        $amenityIds = Amenity::query()->orderBy('position')->pluck('id')->all();

        foreach ($rooms as $pos => [$slug, $name, $ar, $type, $m2, $bed, $ad, $ch, $max, $price, $short, $alt, $objPos, $photos, $am]) {
            $room = Room::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name, 'name_ar' => $ar, 'type' => $type, 'surface_m2' => $m2, 'bed_setup' => $bed,
                'max_adults' => $ad, 'max_children' => $ch, 'max_guests' => $max, 'base_price_cents' => $price * 100,
                'short_description' => $short, 'description' => $short, 'photo_alt' => $alt, 'photo_position' => $objPos,
                'position' => $pos, 'is_published' => true,
            ]);
            $room->amenities()->sync(array_map(fn (int $i) => $amenityIds[$i], $am));
            if ($room->units()->count() === 0) {
                $room->units()->create(['code' => $name]);
            }
            if ($room->getMedia('photos')->isEmpty()) {
                foreach ($photos as $p) {
                    $room->addMedia(public_path(self::IMG.$p.'.webp'))->preservingOriginal()->toMediaCollection('photos');
                }
            }
        }
    }

    private function experiences(): void
    {
        $items = [
            ['hammam-prive', 'Hammam privé', 60, null, 45000, 'per_person', 'Savon noir, kessa, ghassoul et thé à la menthe. Réservé à vous seuls, au sous-sol voûté du riad.', 'hammam'],
            ['cuisine-avec-fatima', 'Cuisine avec Fatima', 180, null, 65000, 'per_person', 'Marché du matin dans les souks, puis tajine, zaalouk et pastilla au lait sur la terrasse.', 'petitdej'],
            ['diner-sur-la-terrasse', 'Dîner sur la terrasse', 120, '4 plats', 38000, 'per_person', 'Servi à la bougie face aux toits. Sur réservation avant 14 h le jour même.', 'terrasse'],
            ['journee-atlas-imlil', 'Journée Atlas, Imlil', 540, null, 150000, 'per_vehicle', 'Chauffeur et guide berbère, déjeuner chez l\'habitant, retour avant le coucher du soleil.', 'atlas'],
        ];
        foreach ($items as $pos => [$slug, $title, $min, $label, $price, $unit, $desc, $img]) {
            $e = Experience::query()->updateOrCreate(['slug' => $slug], [
                'title' => $title, 'summary' => $desc, 'description' => $desc, 'duration_minutes' => $min, 'duration_label' => $label,
                'price_cents' => $price, 'price_unit' => $unit, 'is_bookable_as_extra' => true, 'is_bookable_alone' => $slug !== 'diner-sur-la-terrasse', 'is_published' => true, 'position' => $pos,
            ]);
            if (! $e->hasMedia('photo')) {
                $e->addMedia(public_path(self::IMG.$img.'.webp'))->preservingOriginal()->toMediaCollection('photo');
            }
        }
    }

    private function menus(): void
    {
        $menus = [
            ['breakfast', 'Le petit-déjeuner', 'Servi sur la terrasse ou dans le patio, inclus dans le prix de la chambre.', '08:00', '11:00', null, true, null, [
                'Sur la table' => [['Msemen et baghrir chauds', null], ['Amlou, miel de thym, confitures maison', null], ['Jus d\'orange pressé', null]],
                'Au choix' => [['Œufs à la khlii', null], ['Omelette', null]],
                'Boissons' => [['Thé à la menthe', null], ['Café', null]],
            ]],
            ['lunch', 'Le déjeuner', 'Léger, au patio, à l\'ombre de l\'oranger.', '12:30', '15:00', null, false, 'Sur commande le matin.', [
                'Entrées' => [['Salades marocaines du jour', 9000], ['Zaalouk et taktouka, pain maison', 8000]],
                'Plats' => [['Tajine de poulet, citron confit et olives', 16000], ['Tajine de légumes de saison', 13000], ['Couscous du vendredi', 17000]],
                'Douceurs' => [['Oranges à la cannelle', 5000]],
            ]],
            ['dinner', 'Le dîner sur la terrasse', 'Servi à la bougie face aux toits, en 4 plats.', '19:30', '22:30', 38000, false, 'Sur réservation avant 14 h le jour même.', [
                'Entrée' => [['Harira et chebakia', null]],
                'Briouates' => [['Briouates au fromage frais et aux herbes', null]],
                'Plat' => [['Tajine d\'agneau aux pruneaux et amandes', null], ['Ou pastilla au poulet', null]],
                'Dessert' => [['Pastilla au lait', null]],
            ]],
        ];
        foreach ($menus as $pos => [$type, $name, $intro, $from, $until, $price, $incl, $note, $sections]) {
            $menu = Menu::query()->updateOrCreate(['meal_type' => $type, 'name' => $name], [
                'intro' => $intro, 'served_from' => $from, 'served_until' => $until, 'price_cents' => $price,
                'is_included_in_stay' => $incl, 'booking_note' => $note, 'is_published' => true, 'position' => $pos,
            ]);
            if ($menu->sections()->count() === 0) {
                $sp = 0;
                foreach ($sections as $sname => $items) {
                    $section = $menu->sections()->create(['name' => $sname, 'position' => $sp++]);
                    foreach ($items as $ip => [$iname, $iprice]) {
                        $section->items()->create(['name' => $iname, 'price_cents' => $iprice, 'position' => $ip, 'tags' => []]);
                    }
                }
            }
        }
    }

    private function places(): void
    {
        $places = [['souks', 'Souks', 2, 'walk'], ['mouassine', 'Fontaine Mouassine', 3, 'walk'], ['jardin', 'Le Jardin Secret', 4, 'walk'], ['doukkala', 'Parking Bab Doukkala', 6, 'walk'], ['benyoussef', 'Médersa Ben Youssef', 8, 'walk'], ['jemaa', 'Jemaa el-Fna', 9, 'walk'], ['koutoubia', 'Koutoubia', 12, 'walk'], ['bahia', 'Palais Bahia', 18, 'walk'], ['majorelle', 'Jardin Majorelle', 12, 'taxi']];
        foreach ($places as $pos => [$key, $name, $min, $mode]) {
            Place::query()->updateOrCreate(['key' => $key], ['name' => $name, 'travel_minutes' => $min, 'travel_mode' => $mode, 'position' => $pos, 'is_published' => true]);
        }
    }

    private function reviews(): void
    {
        $r = [
            ['Claire et Paul', 'Lyon, 4 nuits, avril', 'Hassan nous attendait à Bab Doukkala avec un chariot pour les valises. Sans lui, on tournait encore dans les derbs.'],
            ['Marta', 'Barcelone, 3 nuits, octobre', 'Le petit-déjeuner sur la terrasse avec l\'Atlas en fond. Les msemen de Fatima valent le voyage.'],
            ['James', 'Londres, 5 nuits, février', 'Calme total à deux minutes des souks. La chambre Kharroub avec la cheminée allumée le soir.'],
        ];
        foreach ($r as $pos => [$a, $o, $b]) {
            // Avis d'exemple : publiés pour la maquette, à remplacer par de vrais avis.
            Review::query()->firstOrCreate(['author' => $a], ['origin' => $o, 'body' => $b, 'source' => 'Exemple', 'is_published' => true, 'position' => $pos]);
        }
    }

    private function faqs(): void
    {
        $f = [
            ['Comment trouver le riad dans la médina ?', 'Les taxis s\'arrêtent au parking de Bab Doukkala. Hassan vous y attend, porte vos valises et vous guide 6 minutes à pied jusqu\'à la porte.'],
            ['Les enfants sont-ils acceptés ?', 'Oui. La chambre Yasmine accueille 4 personnes et un lit bébé est prêté gratuitement. Le bassin du patio est peu profond mais sans barrière.'],
            ['Fait-il froid en hiver ?', 'Toutes les chambres ont chauffage et climatisation réversibles. Kharroub a une cheminée et des couvertures en laine sont dans chaque chambre.'],
            ['Comment payer ?', 'Carte bancaire, espèces (MAD, EUR) ou virement. Aucun acompte pour une réservation directe de moins de 4 nuits.'],
            ['Et si j\'arrive tard ?', 'La réception est ouverte de 7 h à 23 h. Après 23 h, prévenez-nous : le gardien de nuit vous attend au parking.'],
            ['Peut-on privatiser le riad ?', 'Oui, 7 chambres pour 16 personnes, idéal pour un anniversaire ou une famille. Écrivez-nous pour un tarif.'],
        ];
        foreach ($f as $pos => [$q, $a]) {
            Faq::query()->firstOrCreate(['question' => $q], ['answer' => $a, 'position' => $pos, 'is_published' => true]);
        }
    }
}
