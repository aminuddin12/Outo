<?php

namespace App\Policies;

use App\Models\Cms\PublicPage;
use App\Models\User\User;

class PublicPagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.view') || $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->can('cms.manage') || $user->hasRole('admin');
    }

    public function update(User $user, PublicPage $publicPage): bool
    {
        return $user->can('cms.manage') || $user->hasRole('admin');
    }

    public function delete(User $user, PublicPage $publicPage): bool
    {
        return $user->can('cms.manage') || $user->hasRole('admin');
    }
}
