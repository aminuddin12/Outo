<?php

namespace App\Models\Cms;

use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'public_page_id',
    'section_key',
    'type',
    'payload',
    'translations',
    'sort_order',
    'is_active',
])]
class PublicSection extends Model
{
    use LogsDomainActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'translations' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(PublicPage::class, 'public_page_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function resolvePayload(string $locale, string $fallbackLocale = 'en'): array
    {
        $base = is_array($this->payload) ? $this->payload : [];
        $translations = is_array($this->translations) ? $this->translations : [];

        $localized = $translations[$locale] ?? $translations[$fallbackLocale] ?? [];

        if (! is_array($localized) || $localized === []) {
            return $base;
        }

        return array_replace_recursive($base, $localized);
    }
}
