<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Pricing\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $booking_id
 * @property string $provider
 * @property string $order_id
 * @property string|null $provider_ref
 * @property int $amount_cents
 * @property string $currency
 * @property string $status
 * @property array<string,mixed>|null $payload
 * @property CarbonImmutable|null $paid_at
 * @property-read Booking $booking
 */
class Payment extends Model
{
    public const STATUSES = ['pending' => 'En cours', 'succeeded' => 'Payé', 'failed' => 'Échoué', 'refunded' => 'Remboursé'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'payload' => 'array', 'paid_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function amount(): Money
    {
        return new Money($this->amount_cents, $this->currency);
    }
}
