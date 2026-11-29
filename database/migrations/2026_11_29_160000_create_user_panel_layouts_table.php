<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_panel_layouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('section_slug', 64)->index();
            $table->string('layout_mode', 32)->default('grid');
            $table->unsignedTinyInteger('columns')->default(12);
            $table->string('density', 32)->default('comfortable');
            $table->json('widgets');
            $table->timestamps();

            $table->unique(['user_id', 'section_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_panel_layouts');
    }
};
