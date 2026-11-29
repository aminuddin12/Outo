<?php

namespace App\Policies;

use App\Models\User\User;

class SystemSettingsPolicy
{
    public function manageSettings(User $user): bool
    {
        return $user->can('system.settings') || $user->hasRole('admin');
    }

    public function manageSecurity(User $user): bool
    {
        return $user->can('system.security') || $user->hasRole('admin');
    }

    public function runBackups(User $user): bool
    {
        return $user->can('system.backup') || $user->hasRole('admin');
    }

    public function viewActivity(User $user): bool
    {
        return $user->can('system.activity') || $user->hasRole('admin');
    }
}
