<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('api_access_logs') && ! Schema::hasColumn('api_access_logs', 'api_platform_id')) {
            Schema::table('api_access_logs', function (Blueprint $table): void {
                $table->foreignId('api_platform_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('api_platforms')
                    ->nullOnDelete();
                $table->index(['api_platform_id', 'occurred_at']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('api_access_logs') && Schema::hasColumn('api_access_logs', 'api_platform_id')) {
            Schema::table('api_access_logs', function (Blueprint $table): void {
                $table->dropIndex(['api_platform_id', 'occurred_at']);
                $table->dropConstrainedForeignId('api_platform_id');
            });
        }
    }
};
