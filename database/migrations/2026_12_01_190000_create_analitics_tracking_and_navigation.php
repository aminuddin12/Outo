<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('navigation_items')) {
            Schema::table('navigation_items', function (Blueprint $table): void {
                if (! Schema::hasColumn('navigation_items', 'parent_id')) {
                    $table->foreignId('parent_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('navigation_items')
                        ->cascadeOnDelete();
                }
            });
        }

        $this->seedAnalyticsPermissions();
        $this->seedAnalyticsNavigation();
        $this->upgradeVisitLogs();
        $this->upgradePageEvents();
        $this->createSystemErrorLogsTable();
        $this->createUserAuthLogsTable();
    }

    public function down(): void
    {
        Schema::dropIfExists('user_auth_logs');
        Schema::dropIfExists('system_error_logs');

        if (Schema::hasTable('public_page_events')) {
            Schema::table('public_page_events', function (Blueprint $table): void {
                if (Schema::hasColumn('public_page_events', 'user_id')) {
                    $table->dropConstrainedForeignId('user_id');
                }
                foreach ([
                    'session_id',
                    'ip_address',
                    'ip_hash',
                    'user_agent',
                    'browser',
                    'os',
                    'country_code',
                    'country_name',
                    'region_name',
                    'city',
                    'latitude',
                    'longitude',
                    'timezone',
                    'screen_resolution',
                    'metadata',
                ] as $col) {
                    if (Schema::hasColumn('public_page_events', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('public_visit_logs')) {
            Schema::table('public_visit_logs', function (Blueprint $table): void {
                if (Schema::hasColumn('public_visit_logs', 'user_id')) {
                    $table->dropConstrainedForeignId('user_id');
                }
                foreach ([
                    'session_id',
                    'device_type',
                    'browser',
                    'os',
                    'language',
                    'country_code',
                    'country_name',
                    'region_name',
                    'city',
                    'latitude',
                    'longitude',
                    'timezone',
                    'screen_resolution',
                    'action_name',
                    'duration_ms',
                ] as $col) {
                    if (Schema::hasColumn('public_visit_logs', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('navigation_items')) {
            DB::table('navigation_items')
                ->where('section', 'main')
                ->where('group_key', 'platform')
                ->whereIn('title', ['CMS reports', 'System reports', 'Tracking records', 'Analitics'])
                ->delete();

            Schema::table('navigation_items', function (Blueprint $table): void {
                if (Schema::hasColumn('navigation_items', 'parent_id')) {
                    $table->dropConstrainedForeignId('parent_id');
                }
            });
        }
    }

    private function seedAnalyticsPermissions(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $now = now();

        foreach (['analytics.view', 'analytics.export'] as $permission) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $permission, 'guard_name' => 'web'],
                ['created_at' => $now, 'updated_at' => $now],
            );
        }

        $permissionIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', ['analytics.view', 'analytics.export'])
            ->pluck('id', 'name');

        foreach (['superadmin', 'admin'] as $roleName) {
            $roleId = DB::table('roles')
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->value('id');

            if ($roleId !== null) {
                foreach ($permissionIds as $permissionId) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                    ]);
                }
            }
        }

        $marketingRoleId = DB::table('roles')
            ->where('name', 'marketing')
            ->where('guard_name', 'web')
            ->value('id');

        if ($marketingRoleId !== null && isset($permissionIds['analytics.view'])) {
            DB::table('role_has_permissions')->insertOrIgnore([
                'permission_id' => $permissionIds['analytics.view'],
                'role_id' => $marketingRoleId,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function seedAnalyticsNavigation(): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        $now = now();

        DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'platform')
            ->where('href', '/dashboard')
            ->update(['sort_order' => 1]);

        $parentId = DB::table('navigation_items')
            ->where('section', 'main')
            ->where('group_key', 'platform')
            ->where('title', 'Analitics')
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
                'title' => 'CMS reports',
                'href' => '/analitics/cms-reports',
                'icon' => 'FileBarChart2',
                'permission' => 'analytics.view',
                'sort_order' => 1,
            ],
            [
                'title' => 'System reports',
                'href' => '/analitics/system-reports',
                'icon' => 'ShieldAlert',
                'permission' => 'system.activity',
                'sort_order' => 2,
            ],
            [
                'title' => 'Tracking records',
                'href' => '/analitics/tracking-records',
                'icon' => 'Globe',
                'permission' => 'analytics.view',
                'sort_order' => 3,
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
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }
    }

    private function upgradeVisitLogs(): void
    {
        if (! Schema::hasTable('public_visit_logs')) {
            return;
        }

        Schema::table('public_visit_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('public_visit_logs', 'session_id')) {
                $table->string('session_id', 100)->nullable()->index()->after('ip_hash');
            }
            if (! Schema::hasColumn('public_visit_logs', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('session_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('public_visit_logs', 'device_type')) {
                $table->string('device_type', 32)->default('desktop')->index()->after('referer');
            }
            if (! Schema::hasColumn('public_visit_logs', 'browser')) {
                $table->string('browser', 64)->nullable()->after('device_type');
            }
            if (! Schema::hasColumn('public_visit_logs', 'os')) {
                $table->string('os', 64)->nullable()->after('browser');
            }
            if (! Schema::hasColumn('public_visit_logs', 'language')) {
                $table->string('language', 24)->nullable()->index()->after('os');
            }
            if (! Schema::hasColumn('public_visit_logs', 'country_code')) {
                $table->string('country_code', 8)->nullable()->index()->after('language');
            }
            if (! Schema::hasColumn('public_visit_logs', 'country_name')) {
                $table->string('country_name', 100)->nullable()->after('country_code');
            }
            if (! Schema::hasColumn('public_visit_logs', 'region_name')) {
                $table->string('region_name', 100)->nullable()->after('country_name');
            }
            if (! Schema::hasColumn('public_visit_logs', 'city')) {
                $table->string('city', 100)->nullable()->after('region_name');
            }
            if (! Schema::hasColumn('public_visit_logs', 'latitude')) {
                $table->decimal('latitude', 10, 6)->nullable()->after('city');
            }
            if (! Schema::hasColumn('public_visit_logs', 'longitude')) {
                $table->decimal('longitude', 10, 6)->nullable()->after('latitude');
            }
            if (! Schema::hasColumn('public_visit_logs', 'timezone')) {
                $table->string('timezone', 64)->nullable()->after('longitude');
            }
            if (! Schema::hasColumn('public_visit_logs', 'screen_resolution')) {
                $table->string('screen_resolution', 32)->nullable()->after('timezone');
            }
            if (! Schema::hasColumn('public_visit_logs', 'action_name')) {
                $table->string('action_name', 64)->default('page_view')->after('screen_resolution');
            }
            if (! Schema::hasColumn('public_visit_logs', 'duration_ms')) {
                $table->unsignedInteger('duration_ms')->default(0)->after('action_name');
            }
        });
    }

    private function upgradePageEvents(): void
    {
        if (! Schema::hasTable('public_page_events')) {
            return;
        }

        Schema::table('public_page_events', function (Blueprint $table): void {
            if (! Schema::hasColumn('public_page_events', 'session_id')) {
                $table->string('session_id', 100)->nullable()->index()->after('public_page_id');
            }
            if (! Schema::hasColumn('public_page_events', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('session_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('public_page_events', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('locale');
            }
            if (! Schema::hasColumn('public_page_events', 'ip_hash')) {
                $table->string('ip_hash', 128)->nullable()->index()->after('ip_address');
            }
            if (! Schema::hasColumn('public_page_events', 'user_agent')) {
                $table->text('user_agent')->nullable()->after('ip_hash');
            }
            if (! Schema::hasColumn('public_page_events', 'browser')) {
                $table->string('browser', 64)->nullable()->after('user_agent');
            }
            if (! Schema::hasColumn('public_page_events', 'os')) {
                $table->string('os', 64)->nullable()->after('browser');
            }
            if (! Schema::hasColumn('public_page_events', 'country_code')) {
                $table->string('country_code', 8)->nullable()->index()->after('os');
            }
            if (! Schema::hasColumn('public_page_events', 'country_name')) {
                $table->string('country_name', 100)->nullable()->after('country_code');
            }
            if (! Schema::hasColumn('public_page_events', 'region_name')) {
                $table->string('region_name', 100)->nullable()->after('country_name');
            }
            if (! Schema::hasColumn('public_page_events', 'city')) {
                $table->string('city', 100)->nullable()->after('region_name');
            }
            if (! Schema::hasColumn('public_page_events', 'latitude')) {
                $table->decimal('latitude', 10, 6)->nullable()->after('city');
            }
            if (! Schema::hasColumn('public_page_events', 'longitude')) {
                $table->decimal('longitude', 10, 6)->nullable()->after('latitude');
            }
            if (! Schema::hasColumn('public_page_events', 'timezone')) {
                $table->string('timezone', 64)->nullable()->after('longitude');
            }
            if (! Schema::hasColumn('public_page_events', 'screen_resolution')) {
                $table->string('screen_resolution', 32)->nullable()->after('timezone');
            }
            if (! Schema::hasColumn('public_page_events', 'metadata')) {
                $table->json('metadata')->nullable()->after('screen_resolution');
            }
        });
    }

    private function createSystemErrorLogsTable(): void
    {
        if (Schema::hasTable('system_error_logs')) {
            return;
        }

        Schema::create('system_error_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('source', 24)->default('frontend')->index();
            $table->string('level', 24)->default('error')->index();
            $table->string('category', 64)->default('runtime')->index();
            $table->text('message');
            $table->string('url', 512)->nullable();
            $table->string('route_name', 128)->nullable();
            $table->longText('stack_trace')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('context')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });
    }

    private function createUserAuthLogsTable(): void
    {
        if (Schema::hasTable('user_auth_logs')) {
            return;
        }

        Schema::create('user_auth_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email', 191)->nullable()->index();
            $table->string('event_type', 64)->index();
            $table->string('status', 24)->default('success')->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('device_type', 32)->nullable();
            $table->string('browser', 64)->nullable();
            $table->string('os', 64)->nullable();
            $table->string('country_code', 8)->nullable()->index();
            $table->string('country_name', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });
    }
};
