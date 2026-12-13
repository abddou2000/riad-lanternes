<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Availability\StayPeriod;
use App\Domain\Pricing\Money;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Concerns\LogsActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Le statut ne se modifie JAMAIS directement : passer par App\Actions\Booking\TransitionBooking.
 *
 * @property int $id
 * @property string $reference
 * @property int $guest_id
 * @property BookingStatus $status
 * @property CarbonImmutable $check_in
 * @property CarbonImmutable $check_out
 * @property int $adults
 * @property int $children
 * @property int $rooms_total_cents
 * @property int $extras_total_cents
 * @property int $total_cents
 * @property string $currency
 * @property BookingSource $source
 * @property string|null $arrival_time
 * @property string|null $notes_guest
 * @property string|null $notes_internal
 * @property CarbonImmutable|null $expires_at
 * @property string|null $idempotency_key
 * @property string $public_token
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property-read Guest $guest
 */
class Booking extends Model
{
    use HasFactory, LogsActivity;

    /** Devise unique du riad (contrainte en base) : connue dès la création, avant toute relecture. */
    protected $attributes = ['currency' => 'MAD'];

    protected $fillable = [
        'reference', 'guest_id', 'status', 'check_in', 'check_out', 'adults', 'children',
        'rooms_total_cents', 'extras_total_cents', 'total_cents', 'currency', 'source', 'arrival_time',
        'notes_guest', 'notes_internal', 'expires_at', 'idempotency_key', 'public_token', 'created_by',
    ];

    protected $hidden = ['public_token', 'idempotency_key'];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'source' => BookingSource::class,
            'check_in' => 'immutable_date',
            'check_out' => 'immutable_date',
            'expires_at' => 'immutable_datetime',
            'adults' => 'integer',
            'children' => 'integer',
            'rooms_total_cents' => 'integer',
            'extras_total_cents' => 'integer',
            'total_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<Guest, $this> */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /** @return HasMany<BookingRoom, $this> */
    public function rooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class);
    }

    /** @return HasMany<BookingExtra, $this> */
    public function extras(): HasMany
    {
        return $this->hasMany(BookingExtra::class);
    }

    /** @return HasMany<BookingStatusHistory, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('id');
    }

    /** @return HasManyThrough<RoomNight, BookingRoom, $this> */
    public function nights(): HasManyThrough
    {
        return $this->hasManyThrough(RoomNight::class, BookingRoom::class);
    }

    /** @return HasOne<Invoice, $this> */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }

    public function paidCents(): int
    {
        return (int) $this->payments()->where('status', 'succeeded')->sum('amount_cents');
    }

    public function period(): StayPeriod
    {
        return new StayPeriod($this->check_in, $this->check_out);
    }

    public function total(): Money
    {
        return new Money($this->total_cents, $this->currency);
    }
}
