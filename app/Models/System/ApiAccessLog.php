<?php

namespace App\Models\System;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'scope',
    'method',
    'path',
    'route_name',
    'status_code',
    'duration_ms',
    'user_id',
    'api_platform_id',
    'ip_address',
    'occurred_at',
])]
class ApiAccessLog extends Model
{
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'duration_ms' => 'integer',
            'api_platform_id' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function apiPlatform(): BelongsTo
    {
        return $this->belongsTo(ApiPlatform::class, 'api_platform_id');
    }

    public function scopeOfScope(Builder $query, string $scope): Builder
    {
        return $query->where('scope', $scope);
    }

    public function scopeRecent(Builder $query): Builder
    {
        return $query->orderByDesc('occurred_at')->orderByDesc('id');
    }
}
