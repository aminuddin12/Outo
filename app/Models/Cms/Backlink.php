<?php

namespace App\Models\Cms;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'source_url',
    'target_url',
    'anchor_text',
    'status',
    'clicks',
    'last_checked_at',
    'created_by',
])]
class Backlink extends Model
{
    use SoftDeletes;

    protected $table = 'backlinks';

    protected function casts(): array
    {
        return [
            'clicks' => 'integer',
            'last_checked_at' => 'datetime',
            'status' => 'string',
        ];
    }

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_BROKEN = 'broken';

    public const ALLOWED_STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_BROKEN,
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_INACTIVE);
    }

    public function scopeBroken(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_BROKEN);
    }
}
