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
        if (! Schema::hasTable('api_platforms')) {
            Schema::create('api_platforms', function (Blueprint $table): void {
                $table->id();
                $table->string('identifier', 64)->unique();
                $table->string('name', 120);
                $table->string('public_key', 100)->unique();
                $table->string('secret_hash', 255);
                $table->json('scopes');
                $table->unsignedSmallInteger('rate_limit_per_minute')->default(60);
                $table->unsignedSmallInteger('secret_version')->default(1);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('rotated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('rotated_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
                $table->index(['revoked_at', 'expires_at']);
            });
        }

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->updateOrInsert(
                ['name' => 'api.platforms.manage', 'guard_name' => 'web'],
                ['created_at' => now(), 'updated_at' => now()],
            );

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            $permission = DB::table('permissions')
                ->where('name', 'api.platforms.manage')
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

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        Schema::dropIfExists('api_platforms');
    }
};
