<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $booking_id
 * @property int $room_unit_id
 * @property string $room_name
 * @property int $nights
 * @property int $subtotal_cents
 * @property array<string,int> $nightly_prices
 * @property-read RoomUnit $unit
 * @property-read Booking $booking
 */
class BookingRoom extends Model
{
    protected $fillable = ['booking_id', 'room_unit_id', 'room_name', 'nights', 'subtotal_cents', 'nightly_prices'];

    protected function casts(): array
    {
        return ['nightly_prices' => 'array', 'nights' => 'integer', 'subtotal_cents' => 'integer'];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<RoomUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(RoomUnit::class, 'room_unit_id');
    }

    /** @return HasMany<RoomNight, $this> */
    public function nights(): HasMany
    {
        return $this->hasMany(RoomNight::class);
    }
}
