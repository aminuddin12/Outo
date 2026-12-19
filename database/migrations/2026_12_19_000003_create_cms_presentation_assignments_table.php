<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_presentation_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('target_type', 32); // site, navigation, public_page, page_group, page_type
            $table->unsignedBigInteger('target_id')->nullable(); // nullable for site-global
            $table->foreignId('profile_id')->constrained('cms_presentation_profiles')->cascadeOnDelete();
            $table->unsignedBigInteger('pinned_revision_id')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Unique constraint: one assignment per target (target_type + target_id)
            // For site-global, target_id is null, so we need a partial unique index
            // SQLite doesn't support partial indexes, so we use a composite unique with a placeholder
            $table->unique(['target_type', 'target_id'], 'cms_presentation_assignments_target_unique');
            $table->index(['profile_id', 'target_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_presentation_assignments');
    }
};
