<?php

namespace App\Models\System;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'source',
    'level',
    'category',
    'message',
    'url',
    'route_name',
    'stack_trace',
    'user_id',
    'ip_address',
    'user_agent',
    'context',
    'occurred_at',
])]
class SystemErrorLog extends Model
{
    protected function casts(): array
    {
        return [
            'context' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeOfSource(Builder $query, string $source): Builder
    {
        return $query->where('source', $source);
    }

    public function scopeRecent(Builder $query): Builder
    {
        return $query->orderByDesc('occurred_at')->orderByDesc('id');
    }
}
