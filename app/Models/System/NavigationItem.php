<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'parent_id',
    'section',
    'section_title',
    'section_description',
    'route_prefix',
    'group_key',
    'group_label',
    'group_badge',
    'group_order',
    'title',
    'href',
    'icon',
    'is_external',
    'permission',
    'is_active',
    'sort_order',
])]
class NavigationItem extends Model
{
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'group_order' => 'integer',
            'is_external' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeForSection(Builder $query, string $section): Builder
    {
        return $query->where('section', $section);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('group_order')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
