<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GalleryCategory;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Photo de la galerie (page « Galerie »). Le fichier est dans la médiathèque (collection « photo »).
 *
 * @property int $id
 * @property string|null $title
 * @property string|null $alt
 * @property GalleryCategory $category
 * @property bool $is_published
 * @property int $position
 */
class GalleryPhoto extends Model implements HasMedia
{
    use HasTranslations, InteractsWithMedia, LogsActivity;

    /** @var list<string> */
    protected array $translatable = ['title', 'alt'];

    protected $fillable = ['title', 'alt', 'category', 'is_published', 'position'];

    protected function casts(): array
    {
        return ['category' => GalleryCategory::class, 'is_published' => 'boolean', 'position' => 'integer'];
    }

    /** @param Builder<GalleryPhoto> $q */
    public function scopePublished(Builder $q): void
    {
        $q->where('is_published', true)->orderBy('position')->orderBy('id');
    }

    /** Texte alternatif : saisi, sinon le titre, sinon la rubrique. */
    public function altText(): string
    {
        return (string) ($this->alt ?: ($this->title ?: $this->category->label()));
    }

    /** Image d'illustration installée au départ (à remplacer par une vraie photo du riad). */
    public function isIllustration(): bool
    {
        return (bool) $this->getFirstMedia('photo')?->getCustomProperty('illustration', false);
    }

    /** Prochaine position libre (ajout en fin de galerie). */
    public static function nextPosition(): int
    {
        return ((int) static::query()->max('position')) + 1;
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
}
