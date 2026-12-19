<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_form_definitions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('status')->default('draft'); // draft, published, archived
            $table->text('consent_wording')->nullable();
            $table->string('consent_version')->nullable();
            $table->string('spam_policy')->default('none'); // none, honeypot, rate_limit, captcha
            $table->string('retention_period')->default('1_year');
            $table->json('pii_fields')->nullable();
            $table->json('searchable_fields')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'slug']);
            $table->index(['created_by']);
        });

        $this->seedFormPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_form_definitions');
    }

    private function seedFormPermissions(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $now = now();

        $permissions = [
            'cms.forms.read',
            'cms.forms.manage',
            'cms.forms.publish',
            'cms.forms.export',
        ];

        foreach ($permissions as $permission) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $permission, 'guard_name' => 'web'],
                ['created_at' => $now, 'updated_at' => $now],
            );
        }

        $adminRoleId = DB::table('roles')->where('name', 'admin')->where('guard_name', 'web')->value('id');
        $editorRoleId = DB::table('roles')->where('name', 'editor')->where('guard_name', 'web')->value('id');

        if ($adminRoleId !== null) {
            $formPermissionIds = DB::table('permissions')
                ->whereIn('name', $permissions)
                ->where('guard_name', 'web')
                ->pluck('id');

            foreach ($formPermissionIds as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $adminRoleId,
                ]);
            }
        }

        if ($editorRoleId !== null) {
            $editorPermissionIds = DB::table('permissions')
                ->whereIn('name', ['cms.forms.read', 'cms.forms.manage'])
                ->where('guard_name', 'web')
                ->pluck('id');

            foreach ($editorPermissionIds as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $editorRoleId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
