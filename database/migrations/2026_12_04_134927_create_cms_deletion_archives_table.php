<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_deletion_archives', function (Blueprint $table): void {
            $table->id();
            $table->uuid('deletion_group')->unique();
            $table->string('resource_type', 64);
            $table->unsignedBigInteger('resource_id');
            $table->string('resource_slug')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('archive_disk', 64)->default('cms-archives');
            $table->text('archive_path')->nullable();
            $table->char('checksum', 64)->nullable();
            $table->string('failure_reason', 120)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('restored_at')->nullable();
            $table->unsignedBigInteger('restored_resource_id')->nullable();
            $table->timestamps();

            $table->index(['resource_type', 'resource_id']);
            $table->index(['status', 'expires_at']);
        });

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->updateOrInsert(
                ['name' => 'cms.retention.manage', 'guard_name' => 'web'],
                ['created_at' => now(), 'updated_at' => now()],
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $permission = DB::table('permissions')
                ->where('name', 'cms.retention.manage')
                ->where('guard_name', 'web')
                ->first();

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

        Schema::dropIfExists('cms_deletion_archives');
    }
};
