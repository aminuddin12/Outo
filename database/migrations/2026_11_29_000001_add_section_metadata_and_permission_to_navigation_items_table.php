<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('navigation_items', function (Blueprint $table): void {
            $table->string('section_title', 150)->nullable()->after('section');
            $table->string('section_description', 255)->nullable()->after('section_title');
            $table->string('route_prefix', 100)->nullable()->index()->after('section_description');
            $table->string('permission', 150)->nullable()->after('is_external');
        });

        DB::table('navigation_items')
            ->where('section', 'cp_settings')
            ->update([
                'section_title' => 'Site Configuration',
                'section_description' => 'Manage your company profile and site-wide configuration',
                'route_prefix' => 'cp-settings',
            ]);

        $timestamp = now();

        DB::table('navigation_items')->insert([
            [
                'section' => 'settings',
                'section_title' => 'Settings',
                'section_description' => 'Manage your profile and account settings',
                'route_prefix' => 'settings',
                'group_key' => 'account_settings',
                'group_label' => 'Settings',
                'group_order' => 1,
                'title' => 'Profile',
                'href' => '/settings/profile',
                'icon' => null,
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'settings',
                'section_title' => 'Settings',
                'section_description' => 'Manage your profile and account settings',
                'route_prefix' => 'settings',
                'group_key' => 'account_settings',
                'group_label' => 'Settings',
                'group_order' => 1,
                'title' => 'Security',
                'href' => '/settings/security',
                'icon' => null,
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'settings',
                'section_title' => 'Settings',
                'section_description' => 'Manage your profile and account settings',
                'route_prefix' => 'settings',
                'group_key' => 'account_settings',
                'group_label' => 'Settings',
                'group_order' => 1,
                'title' => 'Appearance',
                'href' => '/settings/appearance',
                'icon' => null,
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('navigation_items')
            ->where('section', 'settings')
            ->delete();

        Schema::table('navigation_items', function (Blueprint $table): void {
            $table->dropColumn(['section_title', 'section_description', 'route_prefix', 'permission']);
        });
    }
};
