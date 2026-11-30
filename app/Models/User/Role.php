<?php

namespace App\Models\User;

use App\Exceptions\ProtectedRoleException;
use App\Traits\LogsDomainActivity;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use LogsDomainActivity;

    public const SUPERADMIN = 'superadmin';

    protected static function booting(): void
    {
        static::updating(function (Role $role): void {
            if ($role->isDirty('name') && $role->getOriginal('name') === self::SUPERADMIN) {
                throw new ProtectedRoleException('The superadmin role is protected and cannot be renamed.');
            }
        });

        static::deleting(function (Role $role): void {
            if ($role->isProtected()) {
                throw new ProtectedRoleException('The superadmin role is protected and cannot be deleted.');
            }
        });
    }

    public function delete(): ?bool
    {
        if ($this->isProtected()) {
            throw new ProtectedRoleException('The superadmin role is protected and cannot be deleted.');
        }

        return parent::delete();
    }

    public function isProtected(): bool
    {
        return $this->name === self::SUPERADMIN;
    }
}
