<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Pricing\Money;
use App\Enums\PriceUnit;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $summary
 * @property string|null $description
 * @property int $duration_minutes
 * @property string|null $duration_label
 * @property int $price_cents
 * @property PriceUnit $price_unit
 * @property int|null $max_people
 * @property int|null $daily_capacity
 * @property bool $is_bookable_alone
 * @property bool $is_bookable_as_extra
 * @property bool $is_published
 * @property int $position
 */
class Experience extends Model implements HasMedia
{
    use HasFactory, HasTranslations, InteractsWithMedia, LogsActivity, SoftDeletes;

    /** @var list<string> */
    protected array $translatable = ['title', 'summary', 'description', 'duration_label'];

    protected $fillable = [
        'slug', 'title', 'summary', 'description', 'duration_minutes', 'duration_label', 'price_cents', 'price_unit',
        'max_people', 'daily_capacity', 'is_bookable_as_extra', 'is_bookable_alone', 'is_published', 'position',
    ];

    protected function casts(): array
    {
        return [
            'price_unit' => PriceUnit::class,
            'is_bookable_as_extra' => 'boolean',
            'is_published' => 'boolean',
            'is_bookable_alone' => 'boolean',
            'daily_capacity' => 'integer',
            'price_cents' => 'integer',
            'duration_minutes' => 'integer',
            'position' => 'integer',
        ];
    }

    /** @param Builder<Experience> $q */
    public function scopePublished(Builder $q): void
    {
        $q->where('is_published', true)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<BookingExtra, $this> */
    public function bookingExtras(): HasMany
    {
        return $this->hasMany(BookingExtra::class);
    }

    public function price(): Money
    {
        return Money::mad($this->price_cents);
    }

    /** « 60 min » / « 3 h » / « 9 h » ou le libellé libre (« 4 plats »). */
    public function durationText(): string
    {
        if ($this->duration_label) {
            return $this->duration_label;
        }
        $m = $this->duration_minutes;

        return $m < 120 ? $m.' min' : (intdiv($m, 60).' h'.($m % 60 ? ' '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) : ''));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('s')->width(800)->format('webp')->quality(80)->nonQueued();
        $this->addMediaConversion('l')->width(1600)->format('webp')->quality(82)->nonQueued();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
