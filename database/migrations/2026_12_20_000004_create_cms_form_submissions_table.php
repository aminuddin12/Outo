<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_form_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('form_definition_id')->constrained('cms_form_definitions')->cascadeOnDelete();
            $table->foreignId('form_revision_id')->constrained('cms_form_revisions')->cascadeOnDelete();
            $table->string('submission_token')->unique();
            $table->json('field_data')->nullable();
            $table->longText('pii_data')->nullable();
            $table->string('ip_hash')->nullable()->index();
            $table->string('consent_version')->nullable();
            $table->timestamp('consent_given_at')->nullable();
            $table->string('status')->default('submitted');
            $table->timestamp('submitted_at');
            $table->timestamp('purge_at')->nullable()->index();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['form_definition_id', 'submitted_at']);
            $table->index(['status', 'purge_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_form_submissions');
    }
};
