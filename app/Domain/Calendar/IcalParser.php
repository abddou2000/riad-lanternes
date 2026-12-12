<?php

declare(strict_types=1);

namespace App\Domain\Calendar;

use Carbon\CarbonImmutable;

/**
 * Lecteur iCal (RFC 5545) limité à ce que publient Airbnb / Booking.com : VEVENT, UID, DTSTART, DTEND, STATUS.
 * Tolérant : un événement mal formé est ignoré, jamais une exception qui bloque toute la synchro.
 */
final class IcalParser
{
    /** @return list<IcalEvent> */
    public function parse(string $ics, ?CarbonImmutable $notBefore = null): array
    {
        $ics = str_replace(["\r\n", "\r"], "\n", $ics);
        $ics = preg_replace("/\n[ \t]/", '', $ics) ?? ''; // lignes repliées
        if (! str_contains($ics, 'BEGIN:VCALENDAR')) {
            throw new \InvalidArgumentException('Ce lien ne renvoie pas un calendrier iCal.');
        }

        $events = [];
        $seen = [];
        preg_match_all('/BEGIN:VEVENT\n(.*?)\nEND:VEVENT/s', $ics, $m);
        foreach ($m[1] as $block) {
            $props = [];
            foreach (explode("\n", $block) as $line) {
                if (! str_contains($line, ':')) {
                    continue;
                }
                [$key, $value] = explode(':', $line, 2);
                $name = strtoupper(explode(';', $key, 2)[0]);
                $props[$name] ??= trim($value);
            }
            if (strtoupper($props['STATUS'] ?? '') === 'CANCELLED' || ! isset($props['DTSTART'])) {
                continue;
            }
            $start = $this->date($props['DTSTART']);
            if ($start === null) {
                continue;
            }
            $end = isset($props['DTEND']) ? $this->date($props['DTEND']) : null;
            $end = ($end === null || $end <= $start) ? $start->addDay() : $end;
            if ($start->diffInDays($end) > 366 || ($notBefore !== null && $end <= $notBefore)) {
                continue;
            }
            $uid = mb_substr($props['UID'] ?? sha1($start->toDateString().$end->toDateString()), 0, 255);
            if (isset($seen[$uid])) {
                continue;
            }
            $seen[$uid] = true;
            $events[] = new IcalEvent($uid, $start, $end, mb_substr($props['SUMMARY'] ?? '', 0, 120));
        }

        return $events;
    }

    private function date(string $value): ?CarbonImmutable
    {
        if (preg_match('/^(\d{4})(\d{2})(\d{2})/', $value, $d) !== 1 || ! checkdate((int) $d[2], (int) $d[3], (int) $d[1])) {
            return null;
        }

        return CarbonImmutable::create((int) $d[1], (int) $d[2], (int) $d[3])->startOfDay();
    }
}
