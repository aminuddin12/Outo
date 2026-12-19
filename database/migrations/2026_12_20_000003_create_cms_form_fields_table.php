<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_form_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('form_revision_id')->constrained('cms_form_revisions')->cascadeOnDelete();
            $table->string('field_key');
            $table->string('field_type');
            $table->json('label');
            $table->json('validation_rules')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_pii')->default(false);
            $table->boolean('is_searchable')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('options')->nullable();
            $table->timestamps();

            $table->index(['form_revision_id', 'sort_order']);
            $table->index(['form_revision_id', 'field_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_form_fields');
    }
};
