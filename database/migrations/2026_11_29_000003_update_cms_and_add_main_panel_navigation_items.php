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
            $table->string('group_badge', 50)->nullable()->after('group_label');
        });

        DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'content_management_service')
            ->update([
                'group_label' => 'CMS',
                'group_badge' => 'Public',
                'group_order' => 2,
            ]);

        DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'site_configuration')
            ->update([
                'group_order' => 4,
            ]);

        $timestamp = now();

        DB::table('navigation_items')->insert([
            [
                'section' => 'main',
                'section_title' => null,
                'section_description' => null,
                'route_prefix' => 'main',
                'group_key' => 'main_panel',
                'group_label' => 'Main Panel',
                'group_badge' => 'Auth',
                'group_order' => 3,
                'title' => 'Pages',
                'href' => '/main/pages',
                'icon' => 'PanelTop',
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'main',
                'section_title' => null,
                'section_description' => null,
                'route_prefix' => 'main',
                'group_key' => 'main_panel',
                'group_label' => 'Main Panel',
                'group_badge' => 'Auth',
                'group_order' => 3,
                'title' => 'Layouts',
                'href' => '/main/layouts',
                'icon' => 'LayoutTemplate',
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'main',
                'section_title' => null,
                'section_description' => null,
                'route_prefix' => 'main',
                'group_key' => 'main_panel',
                'group_label' => 'Main Panel',
                'group_badge' => 'Auth',
                'group_order' => 3,
                'title' => 'Modules',
                'href' => '/main/modules',
                'icon' => 'Blocks',
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'main',
                'section_title' => null,
                'section_description' => null,
                'route_prefix' => 'main',
                'group_key' => 'main_panel',
                'group_label' => 'Main Panel',
                'group_badge' => 'Auth',
                'group_order' => 3,
                'title' => 'Automation',
                'href' => '/main/automation',
                'icon' => 'Workflow',
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'main',
                'section_title' => null,
                'section_description' => null,
                'route_prefix' => 'main',
                'group_key' => 'main_panel',
                'group_label' => 'Main Panel',
                'group_badge' => 'Auth',
                'group_order' => 3,
                'title' => 'Components',
                'href' => '/main/components',
                'icon' => 'Component',
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 5,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'main_panel')
            ->delete();

        DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'content_management_service')
            ->update([
                'group_label' => 'Content Management Service',
                'group_order' => 2,
            ]);

        DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'site_configuration')
            ->update([
                'group_order' => 3,
            ]);

        Schema::table('navigation_items', function (Blueprint $table): void {
            $table->dropColumn('group_badge');
        });
    }
};
