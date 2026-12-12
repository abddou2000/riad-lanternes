<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tarif saisonnier : [starts_on, ends_on[.
 *
 * @property int $id
 * @property int $room_id
 * @property string|null $label
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property int $price_cents
 * @property int $min_nights
 */
class RoomRate extends Model
{
    use LogsActivity;

    protected $fillable = ['room_id', 'label', 'starts_on', 'ends_on', 'price_cents', 'min_nights'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'price_cents' => 'integer',
            'min_nights' => 'integer',
        ];
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }
}
