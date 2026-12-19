<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_presentation_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('profile_id')->constrained('cms_presentation_profiles')->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->unsignedInteger('schema_version')->default(1);
            $table->json('snapshot');
            $table->char('checksum', 64);
            $table->text('change_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['profile_id', 'revision_number']);
            $table->index(['profile_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_presentation_revisions');
    }
};
