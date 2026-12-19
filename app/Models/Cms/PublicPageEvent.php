<?php

namespace App\Models\Cms;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'public_page_id',
    'session_id',
    'user_id',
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
    'continent',
    'ip_address',
    'ip_hash',
    'user_agent',
    'browser',
    'os',
    'country_code',
    'country_name',
    'region_name',
    'city',
    'district',
    'village',
    'latitude',
    'longitude',
    'accuracy_meters',
    'geo_source',
    'geo_permission',
    'timezone',
    'screen_resolution',
    'metadata',
    'occurred_at',
    'client_event_id',
])]
class PublicPageEvent extends Model
{
    protected function casts(): array
    {
        return [
            'scroll_depth' => 'integer',
            'duration_ms' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy_meters' => 'integer',
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(PublicPage::class, 'public_page_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('event_type', $type);
    }
}
