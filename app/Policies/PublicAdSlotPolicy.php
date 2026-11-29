<?php

namespace App\Policies;

use App\Models\Cms\PublicAdSlot;
use App\Models\User\User;

class PublicAdSlotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.ads') || $user->can('cms.manage') || $user->hasRole('admin');
    }

    public function manage(User $user, ?PublicAdSlot $adSlot = null): bool
    {
        return $user->can('cms.ads') || $user->can('cms.manage') || $user->hasRole('admin');
    }
}
