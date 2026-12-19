<?php

namespace App\Models\Cms;

use App\Models\User\User;
use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'profile_key',
    'name',
    'scope',
    'default_values',
    'is_active',
    'draft_revision_id',
    'active_revision_id',
    'created_by',
    'updated_by',
])]
class CmsPresentationProfile extends Model
{
    use LogsDomainActivity;

    public const SCOPE_SITE = 'site';

    public const SCOPE_NAVIGATION = 'navigation';

    public const SCOPE_PAGE_GROUP = 'page_group';

    public const SCOPE_PAGE_TYPE = 'page_type';

    public const SCOPE_PAGE = 'page';

    public const AVAILABLE_SCOPES = [
        self::SCOPE_SITE,
        self::SCOPE_NAVIGATION,
        self::SCOPE_PAGE_GROUP,
        self::SCOPE_PAGE_TYPE,
        self::SCOPE_PAGE,
    ];

    protected function casts(): array
    {
        return [
            'default_values' => 'array',
            'is_active' => 'boolean',
            'draft_revision_id' => 'integer',
            'active_revision_id' => 'integer',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function draftRevision(): BelongsTo
    {
        return $this->belongsTo(CmsPresentationRevision::class, 'draft_revision_id');
    }

    public function activeRevision(): BelongsTo
    {
        return $this->belongsTo(CmsPresentationRevision::class, 'active_revision_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(CmsPresentationRevision::class, 'profile_id')->orderBy('revision_number');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CmsPresentationAssignment::class, 'profile_id');
    }
}
