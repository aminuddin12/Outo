<?php

namespace App\Models\System;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'identifier',
    'name',
    'public_key',
    'secret_hash',
    'scopes',
    'rate_limit_per_minute',
    'secret_version',
    'created_by',
    'rotated_by',
    'revoked_by',
    'expires_at',
    'last_used_at',
    'rotated_at',
    'revoked_at',
])]
#[Hidden(['secret_hash'])]
class ApiPlatform extends Model
{
    public const CONTENT_READ_SCOPE = 'cms.content.read';

    public const ATTRIBUTE_KEY = 'api_platform';

    public const AVAILABLE_SCOPES = [
        self::CONTENT_READ_SCOPE,
    ];

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'rate_limit_per_minute' => 'integer',
            'secret_version' => 'integer',
            'created_by' => 'integer',
            'rotated_by' => 'integer',
            'revoked_by' => 'integer',
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'rotated_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rotator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rotated_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }
}
