<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MealType;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property MealType $meal_type
 * @property string $name
 * @property string|null $intro
 * @property string|null $served_from
 * @property string|null $served_until
 * @property int|null $price_cents
 * @property bool $is_included_in_stay
 * @property string|null $booking_note
 * @property bool $is_published
 * @property int $position
 */
class Menu extends Model
{
    use HasTranslations, LogsActivity, SoftDeletes;

    /** @var list<string> */
    protected array $translatable = ['name', 'intro', 'booking_note'];

    protected $fillable = [
        'meal_type', 'name', 'intro', 'served_from', 'served_until', 'price_cents', 'is_included_in_stay',
        'booking_note', 'is_published', 'position',
    ];

    protected function casts(): array
    {
        return [
            'meal_type' => MealType::class,
            'is_included_in_stay' => 'boolean',
            'is_published' => 'boolean',
            'price_cents' => 'integer',
            'position' => 'integer',
        ];
    }

    /** @return HasMany<MenuSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(MenuSection::class)->orderBy('position')->orderBy('id');
    }

    /** @param Builder<Menu> $q */
    public function scopePublished(Builder $q): void
    {
        $q->where('is_published', true)->orderBy('position')->orderBy('id');
    }

    public function hoursText(): ?string
    {
        if (! $this->served_from || ! $this->served_until) {
            return null;
        }

        return self::hour($this->served_from).' – '.self::hour($this->served_until);
    }

    private static function hour(string $t): string
    {
        [$h, $m] = array_map('intval', explode(':', $t));

        return $h.' h'.($m ? ' '.str_pad((string) $m, 2, '0', STR_PAD_LEFT) : '');
    }
}
