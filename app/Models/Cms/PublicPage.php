<?php

namespace App\Models\Cms;

use App\Traits\HasPublicSlug;
use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Tags\HasTags;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'slug',
    'title',
    'description',
    'meta_title',
    'meta_description',
    'meta_keywords',
    'canonical_url',
    'robots',
    'og_title',
    'og_description',
    'og_image',
    'structured_data',
    'tracking_config',
    'is_published',
    'is_nav_visible',
    'sort_order',
    'header_navigation_id',
    'footer_navigation_id',
    'published_at',
])]
class PublicPage extends Model implements HasMedia
{
    use HasPublicSlug, HasTags, HasTranslations, InteractsWithMedia, LogsDomainActivity;

    public array $translatable = [
        'title',
        'description',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_title',
        'og_description',
    ];

    protected function casts(): array
    {
        return [
            'structured_data' => 'array',
            'tracking_config' => 'array',
            'is_published' => 'boolean',
            'is_nav_visible' => 'boolean',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('og_image')->singleFile();
        $this->addMediaCollection('gallery');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(480)
            ->height(270)
            ->performOnCollections('og_image', 'gallery')
            ->nonQueued();

        $this->addMediaConversion('optimized')
            ->format('webp')
            ->quality(82)
            ->performOnCollections('og_image', 'gallery')
            ->nonQueued();
    }

    public function headerNavigation(): BelongsTo
    {
        return $this->belongsTo(CmsNavigation::class, 'header_navigation_id');
    }

    public function footerNavigation(): BelongsTo
    {
        return $this->belongsTo(CmsNavigation::class, 'footer_navigation_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PublicSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeSections(): HasMany
    {
        return $this->sections()->where('is_active', true);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $builder): void {
                $builder
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeNavVisible(Builder $query): Builder
    {
        return $query->where('is_nav_visible', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
