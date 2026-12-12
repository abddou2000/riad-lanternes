<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Pricing\Money;
use App\Enums\UnitStatus;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $name_ar
 * @property string $type
 * @property int|null $surface_m2
 * @property string|null $bed_setup
 * @property int $max_adults
 * @property int $max_children
 * @property int $max_guests
 * @property int $base_price_cents
 * @property string|null $short_description
 * @property string|null $description
 * @property string|null $photo_alt
 * @property string $photo_position
 * @property int $position
 * @property bool $is_published
 */
class Room extends Model implements HasMedia
{
    use HasFactory, HasTranslations, InteractsWithMedia, LogsActivity, SoftDeletes;

    /** @var list<string> */
    protected array $translatable = ['name', 'type', 'bed_setup', 'short_description', 'description', 'photo_alt'];

    protected $fillable = [
        'slug', 'name', 'name_ar', 'type', 'surface_m2', 'bed_setup', 'max_adults', 'max_children', 'max_guests',
        'base_price_cents', 'short_description', 'description', 'photo_alt', 'photo_position', 'position', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'surface_m2' => 'integer',
            'max_adults' => 'integer',
            'max_children' => 'integer',
            'max_guests' => 'integer',
            'base_price_cents' => 'integer',
            'position' => 'integer',
        ];
    }

    /** @return HasMany<RoomUnit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(RoomUnit::class);
    }

    /** @return HasMany<RoomUnit, $this> */
    public function activeUnits(): HasMany
    {
        return $this->hasMany(RoomUnit::class)->where('status', UnitStatus::Active->value);
    }

    /** @return HasMany<RoomRate, $this> */
    public function rates(): HasMany
    {
        return $this->hasMany(RoomRate::class);
    }

    /** @return BelongsToMany<Amenity, $this> */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class)->orderBy('position');
    }

    /** @param Builder<Room> $q */
    public function scopePublished(Builder $q): void
    {
        $q->where('is_published', true)->orderBy('position')->orderBy('id');
    }

    public function basePrice(): Money
    {
        return Money::mad($this->base_price_cents);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos');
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
