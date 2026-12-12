<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Calendar\IcalExporter;
use App\Http\Controllers\Controller;
use App\Models\IcalFeed;
use App\Models\RoomUnit;
use Illuminate\Http\Response;

/**
 * Flux iCal publics (protégés par un jeton secret de 40 caractères) lus par Airbnb / Booking.com.
 */
final class IcalController extends Controller
{
    public function unit(string $token, IcalExporter $exporter): Response
    {
        $unit = RoomUnit::query()->where('ical_token', $token)->firstOrFail();

        return $this->ics($exporter->export($unit), 'unite-'.$unit->id);
    }

    public function feed(string $token, IcalExporter $exporter): Response
    {
        $feed = IcalFeed::query()->with('unit')->where('export_token', $token)->firstOrFail();

        return $this->ics($exporter->export($feed->unit, $feed->id), 'calendrier-'.$feed->id);
    }

    private function ics(string $body, string $name): Response
    {
        return response($body, 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="'.$name.'.ics"',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
