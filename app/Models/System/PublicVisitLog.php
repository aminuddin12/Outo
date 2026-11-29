<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'page_slug',
    'resolved_slug',
    'ip_address',
    'ip_hash',
    'user_agent',
    'referer',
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
            'visited_at' => 'datetime',
        ];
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
