<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Pricing\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Facture émise : jamais modifiée ni supprimée (pas de route d'édition, FK RESTRICT).
 *
 * @property int $id
 * @property int $year
 * @property int $sequence
 * @property string $number
 * @property int $booking_id
 * @property array<string, string|null> $seller
 * @property array<string, string|null> $customer
 * @property list<array{label:string, quantity:int, unit_cents:int, total_cents:int}> $lines
 * @property int $total_cents
 * @property int $vat_rate_bp
 * @property string $currency
 * @property CarbonImmutable $issued_at
 * @property-read Booking $booking
 */
class Invoice extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'seller' => 'array', 'customer' => 'array', 'lines' => 'array',
            'total_cents' => 'integer', 'vat_rate_bp' => 'integer', 'year' => 'integer', 'sequence' => 'integer',
            'issued_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function total(): Money
    {
        return new Money($this->total_cents, $this->currency);
    }

    /** Prix TTC : HT = TTC / (1 + taux), arrondi au centime ; TVA = TTC − HT (la somme tombe toujours juste). */
    public function net(): Money
    {
        return new Money((int) round($this->total_cents * 10000 / (10000 + $this->vat_rate_bp)), $this->currency);
    }

    public function vat(): Money
    {
        return new Money($this->total_cents - $this->net()->cents, $this->currency);
    }
}
