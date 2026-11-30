<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_pages', function (Blueprint $table): void {
            if (! Schema::hasColumn('public_pages', 'status')) {
                $table->string('status', 32)->default('published')->index()->after('is_published');
            }
            if (! Schema::hasColumn('public_pages', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('footer_navigation_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('public_pages', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('public_pages', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        DB::table('public_pages')
            ->where('is_published', true)
            ->update(['status' => 'published']);

        DB::table('public_pages')
            ->where('is_published', false)
            ->update(['status' => 'draft']);

        Schema::create('public_page_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('public_page_id')->nullable()->constrained('public_pages')->nullOnDelete();
            $table->string('slug', 160)->index();
            $table->string('event_type', 32)->index();
            $table->unsignedSmallInteger('scroll_depth')->nullable();
            $table->string('target_label', 255)->nullable();
            $table->string('from_slug', 160)->nullable();
            $table->string('to_slug', 160)->nullable();
            $table->string('search_query', 255)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('device_type', 32)->default('desktop');
            $table->string('locale', 16)->default('en');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_page_events');

        Schema::table('public_pages', function (Blueprint $table): void {
            if (Schema::hasColumn('public_pages', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
            if (Schema::hasColumn('public_pages', 'updated_by')) {
                $table->dropConstrainedForeignId('updated_by');
            }
            if (Schema::hasColumn('public_pages', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
            if (Schema::hasColumn('public_pages', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
