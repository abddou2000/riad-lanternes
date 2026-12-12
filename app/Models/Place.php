<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TravelMode;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Lieu « Explorer ».
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string|null $category
 * @property int $travel_minutes
 * @property TravelMode $travel_mode
 * @property string|null $map_url
 * @property string|null $description
 * @property bool $is_published
 * @property int $position
 */
class Place extends Model
{
    use HasTranslations, LogsActivity;

    /** @var list<string> */
    protected array $translatable = ['name', 'category', 'description'];

    protected $fillable = ['key', 'name', 'category', 'travel_minutes', 'travel_mode', 'map_url', 'description', 'is_published', 'position'];

    protected function casts(): array
    {
        return ['travel_mode' => TravelMode::class, 'is_published' => 'boolean', 'travel_minutes' => 'integer', 'position' => 'integer'];
    }

    /** @param Builder<Place> $q */
    public function scopePublished(Builder $q): void
    {
        $q->where('is_published', true)->orderBy('position')->orderBy('id');
    }
}
