<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Calendar\SyncIcalFeed;
use App\Models\IcalFeed;
use Illuminate\Console\Command;

final class SyncCalendars extends Command
{
    protected $signature = 'ical:sync';

    protected $description = 'Importe les calendriers Airbnb / Booking.com (blocages des unités)';

    public function handle(SyncIcalFeed $sync): int
    {
        IcalFeed::query()->where('is_active', true)->orderBy('id')->each(function (IcalFeed $feed) use ($sync): void {
            $r = $sync->handle($feed);
            $this->line(sprintf('%s : +%d −%d, %d conflit(s) %s', $feed->name, $r['added'], $r['removed'], count($r['conflicts']), $feed->fresh()?->last_status));
        });

        return self::SUCCESS;
    }
}
