<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fermeture d'une unité (travaux, usage privé). Créée / supprimée via App\Actions\Rooms.
 *
 * @property int $id
 * @property int $room_unit_id
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property string|null $reason
 * @property int|null $created_by
 * @property-read RoomUnit $unit
 */
class RoomBlock extends Model
{
    use LogsActivity;

    protected $fillable = ['room_unit_id', 'starts_on', 'ends_on', 'reason', 'created_by'];

    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'ends_on' => 'immutable_date'];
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
