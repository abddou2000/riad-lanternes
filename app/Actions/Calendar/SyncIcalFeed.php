<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

use App\Actions\Rooms\BlockRoomUnit;
use App\Actions\Rooms\UnblockRoomUnit;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Domain\Calendar\IcalParser;
use App\Models\IcalFeed;
use App\Models\RoomBlock;
use App\Notifications\IcalConflict;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Importe un calendrier externe : chaque réservation Airbnb / Booking.com devient un blocage de l'unité.
 * Idempotent (clé = UID de l'événement). Un conflit (nuit déjà vendue sur le site) n'écrase jamais rien :
 * il est signalé à la réception.
 */
final class SyncIcalFeed
{
    public const MAX_BYTES = 2_000_000;

    public function __construct(
        private readonly IcalParser $parser,
        private readonly BlockRoomUnit $block,
        private readonly UnblockRoomUnit $unblock,
    ) {}

    /**
     * Seulement https vers une adresse publique (pas de requête vers le serveur lui-même ou le réseau interne).
     */
    public static function assertSafeUrl(string $url): void
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            throw new \InvalidArgumentException('Le lien doit commencer par https://');
        }
        if (filter_var($parts['host'], FILTER_VALIDATE_IP)) {
            $ips = [$parts['host']];
        } else {
            /** @var callable(string): list<string> $resolver */
            $resolver = app()->bound('ical.resolver') ? app('ical.resolver') : fn (string $h) => gethostbynamel($h) ?: [];
            $ips = $resolver($parts['host']);
        }
        if ($ips === []) {
            throw new \InvalidArgumentException('Adresse introuvable.');
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new \InvalidArgumentException('Adresse non autorisée.');
            }
        }
    }

    /** @return array{added:int, removed:int, conflicts:list<string>} */
    public function handle(IcalFeed $feed): array
    {
        try {
            self::assertSafeUrl($feed->url);
            $response = Http::withOptions(['allow_redirects' => false])->timeout(20)->accept('text/calendar')->withUserAgent('RiadCalendarSync/1.0')->get($feed->url);
            if (! $response->successful()) {
                throw new \RuntimeException('Le calendrier a répondu '.$response->status().'.');
            }
            $body = $response->body();
            if (strlen($body) > self::MAX_BYTES) {
                throw new \RuntimeException('Calendrier trop volumineux.');
            }
            $events = $this->parser->parse($body, CarbonImmutable::today());
        } catch (\Throwable $e) {
            $feed->forceFill(['last_synced_at' => now(), 'last_status' => 'error', 'last_error' => mb_substr($e->getMessage(), 0, 500)])->save();

            return ['added' => 0, 'removed' => 0, 'conflicts' => []];
        }

        $result = DB::transaction(function () use ($feed, $events): array {
            /** @var IcalFeed $locked */
            $locked = IcalFeed::query()->with('unit')->lockForUpdate()->findOrFail($feed->id);
            $today = CarbonImmutable::today();
            $wanted = [];
            foreach ($events as $ev) {
                $start = $ev->start->max($today); // on ne bloque pas le passé
                if ($ev->end > $start) {
                    $wanted[$ev->uid] = [$start, $ev->end];
                }
            }

            $added = $removed = 0;
            $existing = RoomBlock::query()->where('ical_feed_id', $locked->id)->where('ends_on', '>', $today->toDateString())->get()->keyBy('external_uid');
            foreach ($existing as $uid => $block) {
                $w = $wanted[$uid] ?? null;
                if ($w !== null && $block->ends_on->equalTo($w[1]) && ($block->starts_on->equalTo($w[0]) || $block->starts_on < $today)) {
                    unset($wanted[$uid]); // inchangé

                    continue;
                }
                $this->unblock->handle($block);
                $removed++;
            }

            $conflicts = [];
            foreach ($wanted as $uid => [$start, $end]) {
                try {
                    $this->block->handle($locked->unit, new StayPeriod($start, $end, 366), $locked->name, null, $locked->id, (string) $uid);
                    $added++;
                } catch (BookingException) {
                    $conflicts[] = $start->format('d/m/Y').' → '.$end->format('d/m/Y');
                }
            }

            $previous = $locked->conflicts ?? [];
            $locked->forceFill([
                'last_synced_at' => now(), 'last_status' => $conflicts === [] ? 'ok' : 'conflict',
                'last_error' => null, 'conflicts' => $conflicts === [] ? null : $conflicts,
            ])->save();

            $new = array_values(array_diff($conflicts, $previous));
            if ($new !== []) {
                IcalConflict::dispatchFor($locked, $new); // après commit
            }

            return ['added' => $added, 'removed' => $removed, 'conflicts' => $conflicts];
        });

        return $result;
    }
}
