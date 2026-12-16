<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Enums\GalleryCategory;
use App\Enums\MealType;
use App\Http\Controllers\Controller;
use App\Models\Experience;
use App\Models\Faq;
use App\Models\Menu;
use App\Models\GalleryPhoto;
use App\Models\Place;
use App\Models\Review;
use App\Models\Room;
use App\Support\Settings;
use Illuminate\Contracts\View\View;

final class PageController extends Controller
{
    public function home(): View
    {
        $rooms = Room::query()->published()->with(['media', 'activeUnits'])->get();

        return view('pages.home', [
            'rooms' => $rooms,
            'capacity' => (int) $rooms->sum(fn (Room $r) => $r->max_guests * max(1, $r->activeUnits->count())),
            'experiences' => Experience::query()->published()->with('media')->get(),
            'breakfast' => Menu::query()->published()->where('meal_type', MealType::Breakfast->value)->with('sections.items')->first(),
            'places' => Place::query()->published()->get(),
            'reviews' => Review::query()->published()->get(),
            'faqs' => Faq::query()->published()->get(),
        ]);
    }

    public function table(): View
    {
        $order = array_flip(array_map(fn (MealType $m) => $m->value, MealType::cases()));
        $menus = Menu::query()->published()->with('sections.items')->get()
            ->sortBy(fn (Menu $m) => [$order[$m->meal_type->value], $m->position])->values();

        return view('pages.table', ['menus' => $menus]);
    }

    public function explore(): View
    {
        return view('pages.explore', ['places' => Place::query()->published()->get()]);
    }

    public function gallery(): View
    {
        $photos = GalleryPhoto::query()->published()->with('media')->get()
            ->filter(fn (GalleryPhoto $p) => $p->hasMedia('photo'))->values();
        $categories = collect(GalleryCategory::cases())
            ->filter(fn (GalleryCategory $c) => $photos->contains(fn (GalleryPhoto $p) => $p->category === $c))->values();

        return view('pages.gallery', ['photos' => $photos, 'categories' => $categories]);
    }

    public function infos(): View
    {
        return view('pages.infos', ['faqs' => Faq::query()->published()->get()]);
    }

    public function legal(Settings $settings): View
    {
        return view('pages.legal', ['title' => __('Mentions légales'), 'body' => $settings->get('legal_notice')]);
    }

    public function privacy(Settings $settings): View
    {
        return view('pages.legal', ['title' => __('Confidentialité'), 'body' => $settings->get('privacy_policy')]);
    }
}
