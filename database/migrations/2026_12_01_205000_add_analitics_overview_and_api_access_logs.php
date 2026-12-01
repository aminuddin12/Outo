<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('api_access_logs')) {
            Schema::create('api_access_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('scope', 32)->default('cms')->index();
                $table->string('method', 12)->index();
                $table->string('path', 255)->index();
                $table->string('route_name', 128)->nullable();
                $table->unsignedSmallInteger('status_code')->default(200)->index();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();
            });
        }

        $this->seedOverviewNavigationItem();
    }

    public function down(): void
    {
        if (Schema::hasTable('navigation_items')) {
            DB::table('navigation_items')
                ->where('section', 'main')
                ->where('group_key', 'platform')
                ->where('href', '/analitics/overview')
                ->whereNotNull('parent_id')
                ->delete();

            DB::table('navigation_items')
                ->where('section', 'main')
                ->where('group_key', 'platform')
                ->where('href', '/analitics/cms-reports')
                ->update(['sort_order' => 1]);

            DB::table('navigation_items')
                ->where('section', 'main')
                ->where('group_key', 'platform')
                ->where('href', '/analitics/system-reports')
                ->update(['sort_order' => 2]);

            DB::table('navigation_items')
                ->where('section', 'main')
                ->where('group_key', 'platform')
                ->where('href', '/analitics/tracking-records')
                ->update(['sort_order' => 3]);
        }

        Schema::dropIfExists('api_access_logs');
    }

    private function seedOverviewNavigationItem(): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        $now = now();

        $parentId = DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'platform')
            ->whereNull('parent_id')
            ->where('href', '/analitics')
            ->value('id');

        if ($parentId === null) {
            $parentId = DB::table('navigation_items')->insertGetId([
                'parent_id' => null,
                'section' => 'main',
                'section_title' => 'Analitics',
                'section_description' => 'Realtime visitor behavior, system health, security, and geo tracking telemetry.',
                'route_prefix' => 'analitics',
                'group_key' => 'platform',
                'group_label' => 'Platform',
                'group_badge' => null,
                'group_order' => 1,
                'title' => 'Analitics',
                'href' => '/analitics',
                'icon' => 'BarChart3',
                'is_external' => false,
                'permission' => 'analytics.view',
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $children = [
            [
                'title' => 'Overview',
                'href' => '/analitics/overview',
                'icon' => 'PieChart',
                'permission' => 'analytics.view',
                'sort_order' => 1,
            ],
            [
                'title' => 'CMS reports',
                'href' => '/analitics/cms-reports',
                'icon' => 'FileBarChart2',
                'permission' => 'analytics.view',
                'sort_order' => 2,
            ],
            [
                'title' => 'System reports',
                'href' => '/analitics/system-reports',
                'icon' => 'ShieldAlert',
                'permission' => 'system.activity',
                'sort_order' => 3,
            ],
            [
                'title' => 'Tracking records',
                'href' => '/analitics/tracking-records',
                'icon' => 'Globe',
                'permission' => 'analytics.view',
                'sort_order' => 4,
            ],
        ];

        foreach ($children as $child) {
            DB::table('navigation_items')->updateOrInsert(
                [
                    'section' => 'main',
                    'group_key' => 'platform',
                    'href' => $child['href'],
                ],
                [
                    'parent_id' => $parentId,
                    'section_title' => 'Analitics',
                    'section_description' => 'Realtime visitor behavior, system health, security, and geo tracking telemetry.',
                    'route_prefix' => 'analitics',
                    'group_label' => 'Platform',
                    'group_badge' => null,
                    'group_order' => 1,
                    'title' => $child['title'],
                    'icon' => $child['icon'],
                    'is_external' => false,
                    'permission' => $child['permission'],
                    'is_active' => true,
                    'sort_order' => $child['sort_order'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }
};
