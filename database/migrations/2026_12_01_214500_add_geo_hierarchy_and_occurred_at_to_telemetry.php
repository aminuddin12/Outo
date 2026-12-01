<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('public_visit_logs')) {
            Schema::table('public_visit_logs', function (Blueprint $table): void {
                if (! Schema::hasColumn('public_visit_logs', 'continent')) {
                    $table->string('continent', 64)->nullable()->after('language');
                }
                if (! Schema::hasColumn('public_visit_logs', 'district')) {
                    $table->string('district', 100)->nullable()->after('city');
                }
                if (! Schema::hasColumn('public_visit_logs', 'village')) {
                    $table->string('village', 100)->nullable()->after('district');
                }
            });
        }

        if (Schema::hasTable('public_page_events')) {
            Schema::table('public_page_events', function (Blueprint $table): void {
                if (! Schema::hasColumn('public_page_events', 'continent')) {
                    $table->string('continent', 64)->nullable()->after('locale');
                }
                if (! Schema::hasColumn('public_page_events', 'district')) {
                    $table->string('district', 100)->nullable()->after('city');
                }
                if (! Schema::hasColumn('public_page_events', 'village')) {
                    $table->string('village', 100)->nullable()->after('district');
                }
                if (! Schema::hasColumn('public_page_events', 'occurred_at')) {
                    $table->timestamp('occurred_at')->nullable()->after('metadata');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('public_page_events')) {
            Schema::table('public_page_events', function (Blueprint $table): void {
                foreach (['continent', 'district', 'village', 'occurred_at'] as $col) {
                    if (Schema::hasColumn('public_page_events', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('public_visit_logs')) {
            Schema::table('public_visit_logs', function (Blueprint $table): void {
                foreach (['continent', 'district', 'village'] as $col) {
                    if (Schema::hasColumn('public_visit_logs', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
