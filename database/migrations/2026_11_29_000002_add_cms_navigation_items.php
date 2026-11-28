<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'site_configuration')
            ->update(['group_order' => 3]);

        $timestamp = now();

        DB::table('navigation_items')->insert([
            [
                'section' => 'main',
                'section_title' => null,
                'section_description' => null,
                'route_prefix' => 'cms',
                'group_key' => 'content_management_service',
                'group_label' => 'Content Management Service',
                'group_order' => 2,
                'title' => 'Pages',
                'href' => '/cms/pages',
                'icon' => 'FileText',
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
                'route_prefix' => 'cms',
                'group_key' => 'content_management_service',
                'group_label' => 'Content Management Service',
                'group_order' => 2,
                'title' => 'Sections',
                'href' => '/cms/sections',
                'icon' => 'Layers',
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
                'route_prefix' => 'cms',
                'group_key' => 'content_management_service',
                'group_label' => 'Content Management Service',
                'group_order' => 2,
                'title' => 'Articles & News',
                'href' => '/cms/articles',
                'icon' => 'Newspaper',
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
                'route_prefix' => 'cms',
                'group_key' => 'content_management_service',
                'group_label' => 'Content Management Service',
                'group_order' => 2,
                'title' => 'Services',
                'href' => '/cms/services',
                'icon' => 'Briefcase',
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
                'route_prefix' => 'cms',
                'group_key' => 'content_management_service',
                'group_label' => 'Content Management Service',
                'group_order' => 2,
                'title' => 'Media Library',
                'href' => '/cms/media',
                'icon' => 'Image',
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 5,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
            [
                'section' => 'main',
                'section_title' => null,
                'section_description' => null,
                'route_prefix' => 'cms',
                'group_key' => 'content_management_service',
                'group_label' => 'Content Management Service',
                'group_order' => 2,
                'title' => 'Categories & Tags',
                'href' => '/cms/taxonomies',
                'icon' => 'Tags',
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 6,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'content_management_service')
            ->delete();

        DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'site_configuration')
            ->update(['group_order' => 2]);
    }
};
