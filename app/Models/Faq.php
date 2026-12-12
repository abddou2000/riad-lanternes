<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $question
 * @property string $answer
 * @property bool $is_published
 * @property int $position
 */
class Faq extends Model
{
    use HasTranslations;

    /** @var list<string> */
    protected array $translatable = ['question', 'answer'];

    protected $fillable = ['question', 'answer', 'is_published', 'position'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'position' => 'integer'];
    }

    /** @param Builder<Faq> $q */
    public function scopePublished(Builder $q): void
    {
        $q->where('is_published', true)->orderBy('position')->orderBy('id');
    }
}
