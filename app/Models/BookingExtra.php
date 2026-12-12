<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $booking_id
 * @property int|null $experience_id
 * @property string $label
 * @property int $quantity
 * @property int $unit_price_cents
 * @property int $total_cents
 * @property CarbonImmutable|null $date
 */
class BookingExtra extends Model
{
    protected $fillable = ['booking_id', 'experience_id', 'label', 'quantity', 'unit_price_cents', 'total_cents', 'date'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'quantity' => 'integer', 'unit_price_cents' => 'integer', 'total_cents' => 'integer'];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<Experience, $this> */
    public function experience(): BelongsTo
    {
        return $this->belongsTo(Experience::class)->withTrashed();
    }
}
