<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $now = now();

        foreach (['superadmin', 'admin', 'marketing', 'customer'] as $roleName) {
            DB::table('roles')->updateOrInsert(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['created_at' => $now, 'updated_at' => $now],
            );
        }

        $allPermissionIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->pluck('id');

        $superadminRoleId = DB::table('roles')
            ->where('name', 'superadmin')
            ->where('guard_name', 'web')
            ->value('id');

        if ($superadminRoleId !== null) {
            foreach ($allPermissionIds as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $superadminRoleId,
                ]);
            }
        }

        $adminRoleId = DB::table('roles')
            ->where('name', 'admin')
            ->where('guard_name', 'web')
            ->value('id');

        if ($adminRoleId !== null) {
            $adminPermissionIds = DB::table('permissions')
                ->where('guard_name', 'web')
                ->where('name', '!=', 'cms.layout.manage')
                ->pluck('id');

            foreach ($adminPermissionIds as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $adminRoleId,
                ]);
            }
        }

        $marketingRoleId = DB::table('roles')
            ->where('name', 'marketing')
            ->where('guard_name', 'web')
            ->value('id');

        if ($marketingRoleId !== null) {
            $marketingPermissionIds = DB::table('permissions')
                ->where('guard_name', 'web')
                ->whereIn('name', ['cms.view', 'cms.manage', 'cms.ads'])
                ->pluck('id');

            foreach ($marketingPermissionIds as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $marketingRoleId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        DB::table('roles')
            ->where('guard_name', 'web')
            ->whereIn('name', ['marketing', 'customer'])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
