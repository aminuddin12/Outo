<?php

namespace App\Models\Cms;

use App\Models\User\User;
use App\Traits\HasPublicSlug;
use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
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
    'status',
    'is_nav_visible',
    'sort_order',
    'header_navigation_id',
    'footer_navigation_id',
    'created_by',
    'updated_by',
    'published_at',
    'purge_at',
    'trash_archive_id',
])]
class PublicPage extends Model implements HasMedia
{
    use HasPublicSlug, HasTags, HasTranslations, InteractsWithMedia, LogsDomainActivity, SoftDeletes;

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
            'purge_at' => 'datetime',
            'trash_archive_id' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('og_image')->singleFile();
        $this->addMediaCollection('og_video')->singleFile();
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletionArchive(): BelongsTo
    {
        return $this->belongsTo(CmsDeletionArchive::class, 'trash_archive_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(PublicPageEvent::class, 'public_page_id');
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
            ->where('status', 'published')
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
