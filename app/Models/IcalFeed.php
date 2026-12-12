<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Calendrier externe (Airbnb, Booking.com…) importé en blocages pour une unité.
 *
 * @property int $id
 * @property int $room_unit_id
 * @property string $name
 * @property string $url
 * @property string $export_token
 * @property bool $is_active
 * @property CarbonImmutable|null $last_synced_at
 * @property string|null $last_status
 * @property string|null $last_error
 * @property list<string>|null $conflicts
 * @property-read RoomUnit $unit
 */
class IcalFeed extends Model
{
    use LogsActivity;

    protected $fillable = ['room_unit_id', 'name', 'url', 'is_active'];

    protected $hidden = ['export_token'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_synced_at' => 'immutable_datetime',
            'conflicts' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $feed): void {
            $feed->export_token ??= Str::random(40);
        });
    }

    /** @return BelongsTo<RoomUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(RoomUnit::class, 'room_unit_id');
    }

    /** @return HasMany<RoomBlock, $this> */
    public function blocks(): HasMany
    {
        return $this->hasMany(RoomBlock::class);
    }

    /** Lien à coller dans Airbnb / Booking.com (exclut les blocages venant de ce même calendrier). */
    public function exportUrl(): string
    {
        return route('ical.feed', ['token' => $this->export_token]);
    }
}
