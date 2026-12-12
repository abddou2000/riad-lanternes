<?php

declare(strict_types=1);

namespace App\Domain\Calendar;

use App\Models\RoomBlock;
use App\Models\RoomNight;
use App\Models\RoomUnit;
use Carbon\CarbonImmutable;

/**
 * Publie les nuits occupées d'une unité au format iCal, sans aucune donnée personnelle (« Indisponible »).
 * Les nuits consécutives d'une même réservation / d'un même blocage forment un seul événement.
 */
final class IcalExporter
{
    public function export(RoomUnit $unit, ?int $excludeFeedId = null): string
    {
        $query = RoomNight::query()
            ->where('room_unit_id', $unit->id)
            ->where('night', '>=', CarbonImmutable::today()->subDays(30)->toDateString())
            ->orderBy('night');
        if ($excludeFeedId !== null) {
            $query->where(fn ($q) => $q->whereNull('room_block_id')
                ->orWhereNotIn('room_block_id', RoomBlock::query()->where('ical_feed_id', $excludeFeedId)->select('id')));
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'riad.local';
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Riad//Lanternes//FR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
        ];
        $stamp = CarbonImmutable::now('UTC')->format('Ymd\THis\Z');

        $current = null;
        $flush = function () use (&$current, &$lines, $host, $stamp): void {
            if ($current === null) {
                return;
            }
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:'.$current['key'].'-'.$current['start']->format('Ymd').'@'.$host;
            $lines[] = 'DTSTAMP:'.$stamp;
            $lines[] = 'DTSTART;VALUE=DATE:'.$current['start']->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:'.$current['end']->format('Ymd');
            $lines[] = 'SUMMARY:Indisponible';
            $lines[] = 'END:VEVENT';
            $current = null;
        };

        foreach ($query->cursor() as $night) {
            $key = $night->booking_room_id !== null ? 'b'.$night->booking_room_id : 'k'.$night->room_block_id;
            if ($current !== null && $current['key'] === $key && $current['end']->equalTo($night->night)) {
                $current['end'] = $night->night->addDay();

                continue;
            }
            $flush();
            $current = ['key' => $key, 'start' => $night->night, 'end' => $night->night->addDay()];
        }
        $flush();
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines)."\r\n";
    }
}
