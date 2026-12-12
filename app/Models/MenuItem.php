<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $menu_section_id
 * @property string $name
 * @property string|null $name_ar
 * @property string|null $description
 * @property int|null $price_cents
 * @property list<string>|null $tags
 * @property bool $is_available
 * @property int $position
 */
class MenuItem extends Model
{
    use HasTranslations, LogsActivity, SoftDeletes;

    /** @var list<string> */
    protected array $translatable = ['name', 'description'];

    public const TAGS = ['vegetarien' => 'Végétarien', 'vegan' => 'Végan', 'sans_gluten' => 'Sans gluten', 'epice' => 'Épicé', 'maison' => 'Fait maison'];

    protected $fillable = ['menu_section_id', 'name', 'name_ar', 'description', 'price_cents', 'tags', 'is_available', 'position'];

    protected function casts(): array
    {
        return ['tags' => 'array', 'is_available' => 'boolean', 'price_cents' => 'integer', 'position' => 'integer'];
    }

    /** @return BelongsTo<MenuSection, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(MenuSection::class, 'menu_section_id');
    }
}
