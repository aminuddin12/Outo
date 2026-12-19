<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User\Permission;
use App\Models\User\Role;
use App\Models\User\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->all();

        $rolePermissions = [
            Role::SUPERADMIN => $allPermissions,
            'admin' => array_values(array_filter(
                $allPermissions,
                static fn (string $permission): bool => $permission !== 'cms.layout.manage',
            )),
            'marketing' => [
                'cms.view',
                'cms.manage',
                'cms.ads',
                'analytics.view',
            ],
            'customer' => [],
        ];

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($permissions);
        }

        $accounts = [
            [
                'name' => 'Superadmin Outo',
                'email' => 'superadmin@outo.test',
                'password' => 'Outo@Super2026!',
                'role' => Role::SUPERADMIN,
            ],
            [
                'name' => 'Admin Outo',
                'email' => 'admin@outo.test',
                'password' => 'Outo@Admin2026!',
                'role' => 'admin',
            ],
            [
                'name' => 'Marketing Outo',
                'email' => 'marketing@outo.test',
                'password' => 'Outo@Market2026!',
                'role' => 'marketing',
            ],
            [
                'name' => 'Customer Outo',
                'email' => 'customer@outo.test',
                'password' => 'Outo@Cust2026!',
                'role' => 'customer',
            ],
        ];

        $verifiedAt = now();

        foreach ($accounts as $account) {
            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'email_verified_at' => $verifiedAt,
                    'locale' => 'en',
                ],
            );

            $user->syncRoles([$account['role']]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
