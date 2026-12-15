<?php

namespace App\Models\Cms;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'deletion_group',
    'resource_type',
    'resource_id',
    'resource_slug',
    'actor_id',
    'status',
    'archive_disk',
    'archive_path',
    'checksum',
    'failure_reason',
    'expires_at',
    'verified_at',
    'restored_at',
    'restored_resource_id',
])]
class CmsDeletionArchive extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_FAILED = 'failed';

    public const STATUS_RESTORED = 'restored';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_CLEANUP_PENDING = 'cleanup_pending';

    public const STATUS_EXPIRED = 'expired';

    protected function casts(): array
    {
        return [
            'resource_id' => 'integer',
            'actor_id' => 'integer',
            'restored_resource_id' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'restored_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
