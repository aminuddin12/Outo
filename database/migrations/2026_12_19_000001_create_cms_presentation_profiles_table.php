<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_presentation_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('profile_key', 64)->unique();
            $table->string('name', 120);
            $table->string('scope', 32); // site, navigation, page_group, page_type, page
            $table->json('default_values')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('draft_revision_id')->nullable();
            $table->unsignedBigInteger('active_revision_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scope', 'is_active']);
        });

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->updateOrInsert(
                ['name' => 'cms.presentation.manage', 'guard_name' => 'web'],
                ['created_at' => now(), 'updated_at' => now()]
            );
            DB::table('permissions')->updateOrInsert(
                ['name' => 'cms.presentation.publish', 'guard_name' => 'web'],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $permissionManage = DB::table('permissions')
                ->where('name', 'cms.presentation.manage')
                ->where('guard_name', 'web')
                ->first();
            $permissionPublish = DB::table('permissions')
                ->where('name', 'cms.presentation.publish')
                ->where('guard_name', 'web')
                ->first();

            foreach ([$permissionManage, $permissionPublish] as $permission) {
                if ($permission !== null && Schema::hasTable('role_has_permissions')) {
                    $isAssigned = DB::table('role_has_permissions')
                        ->where('permission_id', $permission->id)
                        ->exists();
                    if (! $isAssigned) {
                        DB::table('permissions')->where('id', $permission->id)->delete();
                    }
                } elseif ($permission !== null) {
                    DB::table('permissions')->where('id', $permission->id)->delete();
                }
            }
        }

        Schema::dropIfExists('cms_presentation_profiles');
    }
};
