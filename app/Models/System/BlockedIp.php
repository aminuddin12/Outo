<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'ip_address',
    'reason',
    'user_agent',
    'hit_count',
    'is_permanent',
    'blocked_until',
    'last_seen_at',
])]
class BlockedIp extends Model
{
    protected function casts(): array
    {
        return [
            'hit_count' => 'integer',
            'is_permanent' => 'boolean',
            'blocked_until' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $builder): void {
            $builder
                ->where('is_permanent', true)
                ->orWhereNull('blocked_until')
                ->orWhere('blocked_until', '>', now());
        });
    }

    public function isCurrentlyBlocked(): bool
    {
        if ($this->is_permanent) {
            return true;
        }

        if ($this->blocked_until === null) {
            return true;
        }

        return $this->blocked_until->isFuture();
    }
}
