<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Pricing\Money;
use App\Models\Concerns\LogsActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $reference
 * @property int $experience_id
 * @property int $guest_id
 * @property CarbonImmutable $date
 * @property string|null $time_slot
 * @property int $people
 * @property string $label
 * @property int $unit_price_cents
 * @property string $price_unit
 * @property int $total_cents
 * @property string $currency
 * @property string $status
 * @property string|null $notes_guest
 * @property string|null $notes_internal
 * @property string $public_token
 * @property-read Experience $experience
 * @property-read Guest $guest
 */
class ExperienceBooking extends Model
{
    use LogsActivity;

    /** Devise unique du riad (contrainte en base) : connue dès la création, avant toute relecture. */
    protected $attributes = ['currency' => 'MAD'];

    public const STATUSES = ['pending' => 'À confirmer', 'confirmed' => 'Confirmée', 'completed' => 'Terminée', 'cancelled' => 'Annulée'];

    /** Statuts qui comptent dans la capacité du jour. */
    public const ACTIVE = ['pending', 'confirmed'];

    protected $guarded = ['*'];

    protected $hidden = ['public_token', 'idempotency_key'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'people' => 'integer', 'total_cents' => 'integer', 'unit_price_cents' => 'integer'];
    }

    /** @return BelongsTo<Experience, $this> */
    public function experience(): BelongsTo
    {
        return $this->belongsTo(Experience::class);
    }

    /** @return BelongsTo<Guest, $this> */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function total(): Money
    {
        return new Money($this->total_cents, $this->currency);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }
}
