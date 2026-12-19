<?php

namespace App\Models\Cms;

use App\Models\User\User;
use App\Traits\LogsDomainActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'target_type',
    'target_id',
    'profile_id',
    'pinned_revision_id',
    'assigned_by',
])]
class CmsPresentationAssignment extends Model
{
    use LogsDomainActivity;

    public const TARGET_SITE = 'site';

    public const TARGET_NAVIGATION = 'navigation';

    public const TARGET_PAGE = 'public_page';

    public const TARGET_PAGE_GROUP = 'page_group';

    public const TARGET_PAGE_TYPE = 'page_type';

    public const AVAILABLE_TARGETS = [
        self::TARGET_SITE,
        self::TARGET_NAVIGATION,
        self::TARGET_PAGE,
        self::TARGET_PAGE_GROUP,
        self::TARGET_PAGE_TYPE,
    ];

    protected function casts(): array
    {
        return [
            'target_id' => 'integer',
            'profile_id' => 'integer',
            'pinned_revision_id' => 'integer',
            'assigned_by' => 'integer',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(CmsPresentationProfile::class, 'profile_id');
    }

    public function pinnedRevision(): BelongsTo
    {
        return $this->belongsTo(CmsPresentationRevision::class, 'pinned_revision_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function targetPage(): BelongsTo
    {
        return $this->belongsTo(PublicPage::class, 'target_id');
    }

    public function targetNavigation(): BelongsTo
    {
        return $this->belongsTo(CmsNavigation::class, 'target_id');
    }
}
