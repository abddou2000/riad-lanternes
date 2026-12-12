<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Experience;
use App\Models\Faq;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\MenuSection;
use App\Models\Place;
use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Traductions anglaises du contenu de départ (modifiables ensuite dans l'admin, section « English »).
 * Ne remplace jamais une traduction déjà saisie.
 */
class EnglishContentSeeder extends Seeder
{
    public function run(): void
    {
        $amenities = ['Climatisation réversible' => 'Air conditioning', 'Chauffage' => 'Heating', 'Wi-Fi' => 'Wi-Fi', 'Salle d\'eau privée' => 'Private shower room',
            'Baignoire en tadelakt' => 'Tadelakt bathtub', 'Terrasse privée' => 'Private terrace', 'Cheminée' => 'Fireplace', 'Coffre-fort' => 'Safe',
            'Sèche-cheveux' => 'Hairdryer', 'Linge de hammam' => 'Hammam linen'];
        foreach ($amenities as $fr => $en) {
            $this->tr(Amenity::query()->where('name', $fr)->first(), ['name' => $en]);
        }

        $rooms = [
            'nouara' => ['Terrace suite', 'king bed (180)', 'Private terrace facing the Atlas, sitting room.', 'Nouara suite opening onto its private terrace, lemon tree and jasmine'],
            'rommane' => ['Superior room', 'king bed (180)', 'Tadelakt bathtub, small sitting area.', 'Rommane room: carved pomegranate-red headboard, window onto the patio'],
            'yasmine' => ['Family room', 'queen bed + 2 single beds', 'Two rooms, up to 4 guests.', 'Yasmine room: sitting room, painted doors and tadelakt bathtub'],
            'zitoun' => ['Double room', 'queen bed (160)', 'Opens onto the patio and the orange tree.', 'The riad patio: orange tree, zellige fountain and stucco arches'],
            'kharroub' => ['Double room', 'queen bed or 2 single beds', 'Fireplace, cedar ceiling.', 'Kharroub room: sand tadelakt, cedar ceiling and mashrabiya'],
            'nakhla' => ['Double room', 'queen bed (160)', 'Gallery with mashrabiya.', 'Nakhla room: sand tadelakt and mashrabiya gallery'],
            'louz' => ['Double room', 'queen bed (160)', 'Tadelakt shower, perfect calm.', 'Shower room in green zellige and tadelakt, brass fittings'],
        ];
        foreach ($rooms as $slug => [$type, $bed, $short, $alt]) {
            $this->tr(Room::query()->where('slug', $slug)->first(), ['type' => $type, 'bed_setup' => $bed, 'short_description' => $short, 'description' => $short, 'photo_alt' => $alt]);
        }

        $exp = [
            'hammam-prive' => ['Private hammam', null, 'Black soap, kessa scrub, ghassoul and mint tea. Just for you, in the riad\'s vaulted basement.'],
            'cuisine-avec-fatima' => ['Cooking with Fatima', null, 'Morning market in the souks, then tagine, zaalouk and milk pastilla on the terrace.'],
            'diner-sur-la-terrasse' => ['Dinner on the terrace', '4 courses', 'Served by candlelight facing the rooftops. Book before 2 pm the same day.'],
            'journee-atlas-imlil' => ['Atlas day trip, Imlil', null, 'Driver and Berber guide, lunch with a local family, back before sunset.'],
        ];
        foreach ($exp as $slug => [$title, $label, $desc]) {
            $this->tr(Experience::query()->where('slug', $slug)->first(), array_filter(['title' => $title, 'duration_label' => $label, 'summary' => $desc, 'description' => $desc]));
        }

        $menus = [
            'breakfast' => ['Breakfast', 'Served on the terrace or in the patio, included in the room rate.', null],
            'lunch' => ['Lunch', 'Light, in the patio, in the shade of the orange tree.', 'Order in the morning.'],
            'dinner' => ['Dinner on the terrace', 'Served by candlelight facing the rooftops, 4 courses.', 'Book before 2 pm the same day.'],
        ];
        foreach ($menus as $type => [$name, $intro, $note]) {
            $this->tr(Menu::query()->where('meal_type', $type)->first(), array_filter(['name' => $name, 'intro' => $intro, 'booking_note' => $note]));
        }
        $sections = ['Sur la table' => 'On the table', 'Au choix' => 'Your choice', 'Boissons' => 'Drinks', 'Entrées' => 'Starters', 'Plats' => 'Mains', 'Douceurs' => 'Sweets',
            'Entrée' => 'Starter', 'Briouates' => 'Briouates', 'Plat' => 'Main course', 'Dessert' => 'Dessert'];
        foreach (MenuSection::query()->get() as $s) {
            if (isset($sections[$s->getRawOriginal('name')])) {
                $this->tr($s, ['name' => $sections[$s->getRawOriginal('name')]]);
            }
        }
        $items = [
            'Msemen et baghrir chauds' => 'Warm msemen and baghrir', 'Amlou, miel de thym, confitures maison' => 'Amlou, thyme honey, homemade jams', 'Jus d\'orange pressé' => 'Fresh orange juice',
            'Œufs à la khlii' => 'Eggs with khlii', 'Omelette' => 'Omelette', 'Thé à la menthe' => 'Mint tea', 'Café' => 'Coffee',
            'Salades marocaines du jour' => 'Moroccan salads of the day', 'Zaalouk et taktouka, pain maison' => 'Zaalouk and taktouka, homemade bread',
            'Tajine de poulet, citron confit et olives' => 'Chicken tagine, preserved lemon and olives', 'Tajine de légumes de saison' => 'Seasonal vegetable tagine', 'Couscous du vendredi' => 'Friday couscous',
            'Oranges à la cannelle' => 'Oranges with cinnamon', 'Harira et chebakia' => 'Harira and chebakia', 'Briouates au fromage frais et aux herbes' => 'Fresh cheese and herb briouates',
            'Tajine d\'agneau aux pruneaux et amandes' => 'Lamb tagine with prunes and almonds', 'Ou pastilla au poulet' => 'Or chicken pastilla', 'Pastilla au lait' => 'Milk pastilla',
        ];
        foreach (MenuItem::query()->get() as $i) {
            if (isset($items[$i->getRawOriginal('name')])) {
                $this->tr($i, ['name' => $items[$i->getRawOriginal('name')]]);
            }
        }

        $places = ['souks' => 'Souks', 'mouassine' => 'Mouassine fountain', 'jardin' => 'Le Jardin Secret', 'doukkala' => 'Bab Doukkala car park', 'benyoussef' => 'Ben Youssef Madrasa', 'jemaa' => 'Jemaa el-Fna square'];
        foreach ($places as $key => $name) {
            $this->tr(Place::query()->where('key', $key)->first(), ['name' => $name]);
        }

        $faqs = [
            'Comment trouver le riad dans la médina ?' => ['How do I find the riad in the medina?', 'Taxis stop at the Bab Doukkala car park. Hassan meets you there, carries your bags and walks you 6 minutes to the door.'],
            'Les enfants sont-ils acceptés ?' => ['Are children welcome?', 'Yes. The Yasmine room sleeps 4 and a baby cot is lent free of charge. The patio pool is shallow but has no barrier.'],
            'Fait-il froid en hiver ?' => ['Is it cold in winter?', 'All rooms have heating and air conditioning. Kharroub has a fireplace and every room has wool blankets.'],
            'Comment payer ?' => ['How can I pay?', 'Card, cash (MAD, EUR) or bank transfer. No deposit for direct bookings of fewer than 4 nights.'],
            'Et si j\'arrive tard ?' => ['What if I arrive late?', 'Reception is open from 7 am to 11 pm. After 11 pm, let us know: the night watchman will meet you at the car park.'],
            'Peut-on privatiser le riad ?' => ['Can we book the whole riad?', 'Yes, 7 rooms for 16 guests, ideal for a birthday or a family. Write to us for a rate.'],
        ];
        foreach ($faqs as $q => [$qe, $ae]) {
            $this->tr(Faq::query()->where('question', $q)->first(), ['question' => $qe, 'answer' => $ae]);
        }
    }

    /** @param array<string, string> $values */
    private function tr(?Model $model, array $values): void
    {
        if ($model === null) {
            return;
        }
        $t = $model->getAttribute('translations') ?? [];
        $t['en'] = array_merge($values, array_filter($t['en'] ?? [], fn ($v) => is_string($v) && $v !== ''));
        $model->forceFill(['translations' => $t])->save();
    }
}
