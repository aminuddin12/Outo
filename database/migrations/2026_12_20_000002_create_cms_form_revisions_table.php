<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_form_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('form_definition_id')->constrained('cms_form_definitions')->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->json('schema');
            $table->text('consent_wording')->nullable();
            $table->string('consent_version')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->unique(['form_definition_id', 'revision_number']);
            $table->index(['form_definition_id', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_form_revisions');
    }
};
