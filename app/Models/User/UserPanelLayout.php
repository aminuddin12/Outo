<?php

namespace App\Models\User;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'section_slug',
    'layout_mode',
    'columns',
    'density',
    'widgets',
])]
class UserPanelLayout extends Model
{
    protected function casts(): array
    {
        return [
            'columns' => 'integer',
            'widgets' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeForSection(Builder $query, string $sectionSlug): Builder
    {
        return $query->where('section_slug', $sectionSlug);
    }
}
