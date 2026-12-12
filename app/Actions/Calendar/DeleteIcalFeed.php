<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

use App\Actions\Rooms\UnblockRoomUnit;
use App\Models\IcalFeed;
use App\Models\RoomBlock;
use Illuminate\Support\Facades\DB;

/** Supprime un calendrier importé et libère ses blocages à venir. */
final class DeleteIcalFeed
{
    public function __construct(private readonly UnblockRoomUnit $unblock) {}

    public function handle(IcalFeed $feed): void
    {
        DB::transaction(function () use ($feed): void {
            RoomBlock::query()->where('ical_feed_id', $feed->id)->where('ends_on', '>', today()->toDateString())
                ->get()->each(fn (RoomBlock $b) => $this->unblock->handle($b));
            $feed->delete();
        });
    }
}
