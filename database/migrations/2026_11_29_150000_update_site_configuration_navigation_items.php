<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('navigation_items')
            ->where('href', '/cp-settings')
            ->update([
                'title' => 'Company',
                'icon' => 'Building2',
                'sort_order' => 1,
                'updated_at' => $now,
            ]);

        $items = [
            ['title' => 'Appearance', 'href' => '/cp-settings/appearance', 'icon' => 'Palette', 'sort_order' => 2],
            ['title' => 'Language', 'href' => '/cp-settings/language', 'icon' => 'Languages', 'sort_order' => 3],
            ['title' => 'Security', 'href' => '/cp-settings/security', 'icon' => 'Shield', 'sort_order' => 4],
            ['title' => 'API', 'href' => '/cp-settings/api', 'icon' => 'KeyRound', 'sort_order' => 5],
            ['title' => 'Developer', 'href' => '/cp-settings/developer', 'icon' => 'Code2', 'sort_order' => 6],
            ['title' => '3rd Party', 'href' => '/cp-settings/third-party', 'icon' => 'Plug', 'sort_order' => 7],
            ['title' => 'Ads Slot', 'href' => '/cp-settings/ads-slot', 'icon' => 'Megaphone', 'sort_order' => 8],
        ];

        $rows = [];

        foreach ($items as $item) {
            $rows[] = [
                'section' => 'main',
                'section_title' => null,
                'section_description' => null,
                'route_prefix' => null,
                'group_key' => 'site_configuration',
                'group_label' => 'Site Configuration',
                'group_badge' => null,
                'group_order' => 4,
                'title' => $item['title'],
                'href' => $item['href'],
                'icon' => $item['icon'],
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => $item['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $rows[] = [
                'section' => 'cp_settings',
                'section_title' => 'Site Configuration',
                'section_description' => 'Manage your company profile and site-wide configuration',
                'route_prefix' => 'cp-settings',
                'group_key' => 'site_configuration',
                'group_label' => 'Site Configuration',
                'group_badge' => null,
                'group_order' => 1,
                'title' => $item['title'],
                'href' => $item['href'],
                'icon' => $item['icon'],
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => $item['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('navigation_items')->insert($rows);
    }

    public function down(): void
    {
        $hrefs = [
            '/cp-settings/appearance',
            '/cp-settings/language',
            '/cp-settings/security',
            '/cp-settings/api',
            '/cp-settings/developer',
            '/cp-settings/third-party',
            '/cp-settings/ads-slot',
        ];

        DB::table('navigation_items')
            ->whereIn('href', $hrefs)
            ->delete();

        DB::table('navigation_items')
            ->where('href', '/cp-settings')
            ->update([
                'title' => 'Company Settings',
                'updated_at' => now(),
            ]);
    }
};
