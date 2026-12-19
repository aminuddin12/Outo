<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backlinks', function (Blueprint $table): void {
            $table->id();
            $table->string('source_url')->index();
            $table->string('target_url')->index();
            $table->string('anchor_text')->nullable();
            $table->string('status')->default('active'); // active, inactive, broken
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backlinks');
    }
};
