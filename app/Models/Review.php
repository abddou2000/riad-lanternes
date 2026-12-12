<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $author
 * @property string|null $origin
 * @property string $body
 * @property string|null $source
 * @property int|null $rating
 * @property bool $is_published
 * @property int $position
 */
class Review extends Model
{
    protected $fillable = ['author', 'origin', 'body', 'source', 'rating', 'is_published', 'position'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'rating' => 'integer', 'position' => 'integer'];
    }

    /** @param Builder<Review> $q */
    public function scopePublished(Builder $q): void
    {
        $q->where('is_published', true)->orderBy('position')->orderBy('id');
    }
}
