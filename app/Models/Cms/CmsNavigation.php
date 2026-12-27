<?php

namespace App\Models\Cms;

use App\Traits\HasPublicSlug;
use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'slug',
    'scope',
    'brand_name',
    'tagline',
    'logo_url',
    'nav_items',
    'cta_actions',
    'footer_columns',
    'copyright_text',
    'style_variant',
    'is_default',
    'is_active',
])]
class CmsNavigation extends Model
{
    use HasPublicSlug, LogsDomainActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'nav_items' => 'array',
            'cta_actions' => 'array',
            'footer_columns' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function headerPages(): HasMany
    {
        return $this->hasMany(PublicPage::class, 'header_navigation_id');
    }

    public function footerPages(): HasMany
    {
        return $this->hasMany(PublicPage::class, 'footer_navigation_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeDefaultPreset(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }
}
