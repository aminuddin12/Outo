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
                if (! Schema::hasColumn('public_visit_logs', 'accuracy_meters')) {
                    $table->unsignedInteger('accuracy_meters')->nullable()->after('longitude');
                }
                if (! Schema::hasColumn('public_visit_logs', 'geo_source')) {
                    $table->string('geo_source', 32)->default('ip_fallback')->after('accuracy_meters');
                }
                if (! Schema::hasColumn('public_visit_logs', 'geo_permission')) {
                    $table->string('geo_permission', 24)->default('prompt')->after('geo_source');
                }
            });
        }

        if (Schema::hasTable('public_page_events')) {
            Schema::table('public_page_events', function (Blueprint $table): void {
                if (! Schema::hasColumn('public_page_events', 'accuracy_meters')) {
                    $table->unsignedInteger('accuracy_meters')->nullable()->after('longitude');
                }
                if (! Schema::hasColumn('public_page_events', 'geo_source')) {
                    $table->string('geo_source', 32)->default('ip_fallback')->after('accuracy_meters');
                }
                if (! Schema::hasColumn('public_page_events', 'geo_permission')) {
                    $table->string('geo_permission', 24)->default('prompt')->after('geo_source');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('public_page_events')) {
            Schema::table('public_page_events', function (Blueprint $table): void {
                foreach (['accuracy_meters', 'geo_source', 'geo_permission'] as $col) {
                    if (Schema::hasColumn('public_page_events', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('public_visit_logs')) {
            Schema::table('public_visit_logs', function (Blueprint $table): void {
                foreach (['accuracy_meters', 'geo_source', 'geo_permission'] as $col) {
                    if (Schema::hasColumn('public_visit_logs', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
