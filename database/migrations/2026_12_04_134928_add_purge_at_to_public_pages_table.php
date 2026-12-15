<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_pages', function (Blueprint $table): void {
            $table->timestamp('purge_at')->nullable()->after('deleted_at');
            $table->foreignId('trash_archive_id')
                ->nullable()
                ->after('purge_at')
                ->constrained('cms_deletion_archives')
                ->nullOnDelete();
            $table->index(['deleted_at', 'purge_at']);
        });
    }

    public function down(): void
    {
        Schema::table('public_pages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('trash_archive_id');
            $table->dropIndex(['deleted_at', 'purge_at']);
            $table->dropColumn('purge_at');
        });
    }
};
