<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une nuit occupée d'une unité. UNIQUE(room_unit_id, night) en base.
 *
 * @property int $id
 * @property int $room_unit_id
 * @property CarbonImmutable $night
 * @property int|null $booking_room_id
 * @property int|null $room_block_id
 */
class RoomNight extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['room_unit_id', 'night', 'booking_room_id', 'room_block_id'];

    protected function casts(): array
    {
        return ['night' => 'immutable_date'];
    }

    /** @return BelongsTo<RoomUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(RoomUnit::class, 'room_unit_id');
    }

    /** @return BelongsTo<BookingRoom, $this> */
    public function bookingRoom(): BelongsTo
    {
        return $this->belongsTo(BookingRoom::class);
    }

    /** @return BelongsTo<RoomBlock, $this> */
    public function block(): BelongsTo
    {
        return $this->belongsTo(RoomBlock::class, 'room_block_id');
    }
}
