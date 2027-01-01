<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('setting_categories')) {
            Schema::create('setting_categories', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('machine_name')->unique();
                $table->string('icon')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_system')->default(false);
                $table->json('data')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('system_settings')) {
            Schema::create('system_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('setting_categories')->onDelete('cascade');
                $table->string('key')->unique();
                $table->string('label');
                $table->string('type')->default('text');
                $table->string('group')->nullable();
                $table->boolean('is_encrypted')->default(false);
                $table->string('env_key')->nullable();
                $table->text('value')->nullable();
                $table->json('options')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('themes')) {
            Schema::create('themes', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->nullable()->unique();
                $table->json('config')->nullable();
                $table->boolean('is_active')->default(false);
                $table->boolean('is_system')->default(true);
                $table->boolean('is_scheduled')->default(false);
                $table->date('scheduled_start')->nullable();
                $table->date('scheduled_end')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('system_translations')) {
            Schema::create('system_translations', function (Blueprint $table) {
                $table->ulid('id')->primary();
                $table->string('locale')->index();
                $table->string('group')->index();
                $table->string('key');
                $table->text('value')->nullable();
                $table->timestamps();

                $table->unique(['locale', 'group', 'key']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_translations');
        Schema::dropIfExists('themes');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('setting_categories');
    }
};
