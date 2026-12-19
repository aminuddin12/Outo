<?php

namespace App\Models\Cms;

use App\Models\User\User;
use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'profile_id',
    'revision_number',
    'schema_version',
    'snapshot',
    'checksum',
    'change_note',
    'created_by',
])]
class CmsPresentationRevision extends Model
{
    use LogsDomainActivity;

    protected function casts(): array
    {
        return [
            'profile_id' => 'integer',
            'revision_number' => 'integer',
            'schema_version' => 'integer',
            'snapshot' => 'array',
            'created_by' => 'integer',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(CmsPresentationProfile::class, 'profile_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
