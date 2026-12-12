<?php

declare(strict_types=1);

namespace App\Actions\Rooms;

use App\Models\RoomBlock;
use App\Models\RoomNight;
use Illuminate\Support\Facades\DB;

final class UnblockRoomUnit
{
    public function handle(RoomBlock $block): void
    {
        DB::transaction(function () use ($block): void {
            RoomNight::query()->where('room_block_id', $block->id)->delete();
            $block->delete();
        });
    }
}
