<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property int $position
 */
class Amenity extends Model
{
    use HasTranslations;

    /** @var list<string> */
    protected array $translatable = ['name'];

    protected $fillable = ['name', 'position'];

    /** @return BelongsToMany<Room, $this> */
    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class);
    }
}
