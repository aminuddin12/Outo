<?php

namespace App\Models\System;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'page_slug',
    'resolved_slug',
    'ip_address',
    'ip_hash',
    'session_id',
    'user_id',
    'user_agent',
    'referer',
    'device_type',
    'browser',
    'os',
    'language',
    'continent',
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
    'action_name',
    'duration_ms',
    'is_bot',
    'is_blocked',
    'block_reason',
    'risk_score',
    'status_code',
    'visited_at',
])]
class PublicVisitLog extends Model
{
    protected function casts(): array
    {
        return [
            'is_bot' => 'boolean',
            'is_blocked' => 'boolean',
            'risk_score' => 'integer',
            'status_code' => 'integer',
            'duration_ms' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy_meters' => 'integer',
            'visited_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeBots(Builder $query): Builder
    {
        return $query->where('is_bot', true);
    }

    public function scopeHumans(Builder $query): Builder
    {
        return $query->where('is_bot', false);
    }

    public function scopeBlocked(Builder $query): Builder
    {
        return $query->where('is_blocked', true);
    }

    public function scopeRecent(Builder $query): Builder
    {
        return $query->orderByDesc('visited_at')->orderByDesc('id');
    }
}
