<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UnitStatus;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Chambre physique réservable.
 *
 * @property int $id
 * @property int $room_id
 * @property string $code
 * @property UnitStatus $status
 * @property string|null $ical_token
 * @property string|null $notes
 * @property-read Room $room
 */
class RoomUnit extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = ['room_id', 'code', 'status', 'notes'];

    protected $hidden = ['ical_token'];

    protected static function booted(): void
    {
        static::creating(function (self $unit): void {
            $unit->ical_token ??= Str::random(40);
        });
    }

    /** Calendrier complet de l'unité (toutes les nuits occupées), pour un autre site de réservation. */
    public function icalUrl(): string
    {
        return route('ical.unit', ['token' => (string) $this->ical_token]);
    }

    /** @return HasMany<IcalFeed, $this> */
    public function feeds(): HasMany
    {
        return $this->hasMany(IcalFeed::class);
    }

    protected function casts(): array
    {
        return ['status' => UnitStatus::class];
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    /** @return HasMany<RoomNight, $this> */
    public function nights(): HasMany
    {
        return $this->hasMany(RoomNight::class);
    }

    public function hasFutureNights(): bool
    {
        return $this->nights()->where('night', '>=', today()->toDateString())->exists();
    }
}
