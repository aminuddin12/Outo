<?php

namespace App\Models\Cms;

use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

#[Fillable([
    'key',
    'name',
    'placement',
    'format',
    'page_slug',
    'badge',
    'title',
    'description',
    'cta_label',
    'target_url',
    'image_url',
    'sponsor_name',
    'is_active',
    'priority',
    'starts_at',
    'ends_at',
    'impressions_count',
    'clicks_count',
])]
class PublicAdSlot extends Model implements HasMedia
{
    use HasTranslations, InteractsWithMedia, LogsDomainActivity, SoftDeletes;

    public array $translatable = [
        'badge',
        'title',
        'description',
        'cta_label',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'priority' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'impressions_count' => 'integer',
            'clicks_count' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('creative')->singleFile();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeWithinSchedule(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where(function (Builder $builder) use ($now): void {
                $builder->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $builder) use ($now): void {
                $builder->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function scopeForPage(Builder $query, string $slug): Builder
    {
        return $query->where(function (Builder $builder) use ($slug): void {
            $builder->whereNull('page_slug')->orWhere('page_slug', $slug);
        });
    }

    public function scopeForPlacement(Builder $query, string $placement): Builder
    {
        return $query->where('placement', $placement);
    }

    public function scopePrioritized(Builder $query): Builder
    {
        return $query->orderBy('priority')->orderBy('id');
    }
}
