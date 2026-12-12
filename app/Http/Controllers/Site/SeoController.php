<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Experience;
use App\Models\Room;
use Illuminate\Http\Response;

/**
 * sitemap.xml et robots.txt générés depuis la base (seulement le contenu publié).
 */
final class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect(['home', 'rooms.index', 'table', 'experiences.index', 'explore', 'infos', 'booking.search'])
            ->map(fn (string $r) => ['loc' => route($r), 'lastmod' => null]);

        Room::query()->published()->get(['slug', 'updated_at'])
            ->each(fn (Room $r) => $urls->push(['loc' => route('rooms.show', $r), 'lastmod' => $r->updated_at?->toAtomString()]));
        Experience::query()->published()->get(['slug', 'updated_at'])
            ->each(fn (Experience $e) => $urls->push(['loc' => route('experiences.show', $e), 'lastmod' => $e->updated_at?->toAtomString()]));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'.($u['lastmod'] ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '')."</url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $body = app()->isProduction()
            ? "User-agent: *\nDisallow: /admin\nDisallow: /reservation/\nDisallow: /reserver/coordonnees\n\nSitemap: ".route('sitemap')."\n"
            : "User-agent: *\nDisallow: /\n"; // jamais indexer une préproduction

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
