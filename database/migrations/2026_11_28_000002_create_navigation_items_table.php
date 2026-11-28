<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navigation_items', function (Blueprint $table): void {
            $table->id();
            $table->string('section', 50)->default('main')->index();
            $table->string('group_key', 100);
            $table->string('group_label', 150);
            $table->unsignedInteger('group_order')->default(0);
            $table->string('title', 150);
            $table->string('href', 255);
            $table->string('icon', 100)->nullable();
            $table->boolean('is_external')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $timestamp = now();

        DB::table('navigation_items')->insert([
            [
                'section' => 'main',
                'group_key' => 'platform',
                'group_label' => 'Platform',
                'group_order' => 1,
                'title' => 'Dashboard',
                'href' => '/dashboard',
                'icon' => 'LayoutGrid',
                'is_external' => false,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'main',
                'group_key' => 'site_configuration',
                'group_label' => 'Site Configuration',
                'group_order' => 2,
                'title' => 'Company Settings',
                'href' => '/cp-settings',
                'icon' => 'Building2',
                'is_external' => false,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'cp_settings',
                'group_key' => 'site_configuration',
                'group_label' => 'Site Configuration',
                'group_order' => 1,
                'title' => 'Company Settings',
                'href' => '/cp-settings',
                'icon' => 'Building2',
                'is_external' => false,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'footer',
                'group_key' => 'footer',
                'group_label' => 'Resources',
                'group_order' => 1,
                'title' => 'Repository',
                'href' => 'https://github.com/laravel/vue-starter-kit',
                'icon' => 'FolderGit2',
                'is_external' => true,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'footer',
                'group_key' => 'footer',
                'group_label' => 'Resources',
                'group_order' => 1,
                'title' => 'Documentation',
                'href' => 'https://laravel.com/docs/starter-kits#vue',
                'icon' => 'BookOpen',
                'is_external' => true,
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_items');
    }
};
