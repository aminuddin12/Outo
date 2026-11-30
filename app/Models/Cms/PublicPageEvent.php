<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'public_page_id',
    'slug',
    'event_type',
    'scroll_depth',
    'target_label',
    'from_slug',
    'to_slug',
    'search_query',
    'duration_ms',
    'device_type',
    'locale',
])]
class PublicPageEvent extends Model
{
    protected function casts(): array
    {
        return [
            'scroll_depth' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(PublicPage::class, 'public_page_id');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('event_type', $type);
    }
}
