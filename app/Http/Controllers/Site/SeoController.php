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
        /** @var list<array{0:string, 1:mixed, 2:?string}> $pages  route, paramètres, lastmod */
        $pages = array_map(fn (string $r) => [$r, [], null], ['home', 'rooms.index', 'table', 'experiences.index', 'explore', 'gallery', 'infos', 'booking.search']);
        Room::query()->published()->get(['slug', 'updated_at'])
            ->each(function (Room $r) use (&$pages): void {
                $pages[] = ['rooms.show', $r, $r->updated_at?->toAtomString()];
            });
        Experience::query()->published()->get(['slug', 'updated_at'])
            ->each(function (Experience $e) use (&$pages): void {
                $pages[] = ['experiences.show', $e, $e->updated_at?->toAtomString()];
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";
        foreach ($pages as [$name, $params, $lastmod]) {
            $alts = ['fr' => route($name, $params), 'en' => route('en.'.$name, $params)];
            $links = '';
            foreach ($alts as $lang => $href) {
                $links .= '<xhtml:link rel="alternate" hreflang="'.$lang.'" href="'.e($href).'"/>';
            }
            foreach ($alts as $loc) {
                $xml .= '  <url><loc>'.e($loc).'</loc>'.($lastmod ? '<lastmod>'.$lastmod.'</lastmod>' : '').$links."</url>\n";
            }
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $body = app()->isProduction()
            ? "User-agent: *\nDisallow: /admin\nDisallow: /reservation/\nDisallow: /reserver/coordonnees\nDisallow: /en/booking/\nDisallow: /en/book/details\n\nSitemap: ".route('sitemap')."\n"
            : "User-agent: *\nDisallow: /\n"; // jamais indexer une préproduction

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
