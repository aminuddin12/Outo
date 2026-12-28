<?php

use App\Helpers\IpFingerprintHelper;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicPageEvent;
use App\Models\System\PublicVisitLog;
use App\Models\User\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Inertia\Testing\AssertableInertia as Assert;

test('platform navigation exposes Analitics dropdown children in order below Dashboard', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->withoutVite()
        ->actingAs($superadmin)
        ->get(route('analitics.show', ['section' => 'cms-reports']))
        ->assertOk()
        ->assertInertia(function (Assert $inertia): void {
            $inertia->component('analitics/main');

            $props = $inertia->toArray()['props'];
            $platformGroup = collect($props['navigation']['main'])->firstWhere('label', 'Platform');
            expect($platformGroup)->not->toBeNull();

            $titles = collect($platformGroup['items'])->pluck('title')->values()->all();
            expect($titles)->toBe(['Dashboard', 'Analitics']);

            $analiticsItem = $platformGroup['items'][1];
            expect(collect($analiticsItem['children'])->pluck('title')->values()->all())
                ->toBe(['Overview', 'CMS reports', 'System reports', 'Tracking records']);
        });
});

test('cms reports, tracking records, and telemetry enrichment store complete visitor trace', function () {
    $admin = User::factory()->create(['name' => 'Admin Analyst']);
    $admin->assignRole('admin');

    PublicPage::query()->create([
        'slug' => 'pricing',
        'title' => ['en' => 'Pricing'],
        'description' => ['en' => 'Pricing page'],
        'status' => 'published',
        'is_published' => true,
        'is_nav_visible' => true,
        'sort_order' => 2,
    ]);

    PublicVisitLog::query()->create([
        'page_slug' => 'pricing',
        'resolved_slug' => 'pricing',
        'ip_address' => '103.10.20.30',
        'ip_hash' => IpFingerprintHelper::hashIp('103.10.20.30'),
        'session_id' => 'sess-001',
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/126.0.0.0 Safari/537.36',
        'device_type' => 'desktop',
        'browser' => 'Chrome 126',
        'os' => 'Macintosh',
        'language' => 'id',
        'country_code' => 'ID',
        'country_name' => 'Indonesia',
        'region_name' => 'Jakarta',
        'city' => 'Jakarta',
        'latitude' => -6.2088,
        'longitude' => 106.8456,
        'timezone' => 'Asia/Jakarta',
        'screen_resolution' => '1440x900',
        'action_name' => 'page_view',
        'duration_ms' => 1200,
        'status_code' => 200,
        'visited_at' => now(),
    ]);

    $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X) AppleWebKit/605.1.15 Safari/604.1')
        ->withServerVariables(['REMOTE_ADDR' => '103.10.20.30'])
        ->postJson('/api/v1/public/telemetry', [
            'slug' => 'pricing',
            'event_type' => 'click',
            'target_label' => 'Start Free Trial',
            'duration_ms' => 4200,
            'device_type' => 'mobile',
            'locale' => 'id',
            'timezone' => 'Asia/Jakarta',
            'screen_resolution' => '390x844',
            'session_id' => 'sess-001',
        ])
        ->assertCreated()
        ->assertJsonPath('data.recorded', true);

    $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/125.0.0.0 Safari/537.36')
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.45'])
        ->postJson('/api/v1/public/telemetry', [
            'slug' => 'pricing',
            'event_type' => 'scroll',
            'scroll_depth' => 75,
            'duration_ms' => 2500,
            'device_type' => 'desktop',
            'locale' => 'en',
            'timezone' => 'America/New_York',
            'screen_resolution' => '1920x1080',
            'session_id' => 'sess-002',
        ])
        ->assertCreated()
        ->assertJsonPath('data.recorded', true);

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('analitics.show', ['section' => 'cms-reports']))
        ->assertOk()
        ->assertInertia(function (Assert $inertia): void {
            $inertia
                ->component('analitics/main')
                ->where('section.slug', 'cms-reports')
                ->has('cmsReports.allReports', 2)
                ->has('cmsReports.pagesReports');

            $allReports = collect($inertia->toArray()['props']['cmsReports']['allReports']);
            $idGroup = $allReports->firstWhere('country_code', 'ID');
            expect($idGroup)->not->toBeNull();
            expect($idGroup['total_records'])->toBe(2);
            expect($idGroup['visits_count'])->toBe(1);
            expect($idGroup['actions_count'])->toBe(1);
            expect($idGroup['actions'])->toHaveCount(2);

            $usGroup = $allReports->firstWhere('country_code', 'US');
            expect($usGroup)->not->toBeNull();
            expect($usGroup['total_records'])->toBe(1);
        });

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('analitics.show', ['section' => 'tracking-records']))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('analitics/main')
            ->where('section.slug', 'tracking-records')
            ->has('trackingRecords.mapPoints', 2)
            ->where('trackingRecords.mapPoints.0.city', 'Jakarta')
            ->where('trackingRecords.mapPoints.0.country_code', 'ID'),
        );
});

test('system reports capture frontend errors, auth events, and enforce role permissions', function () {
    $superadmin = User::factory()->create(['name' => 'Root Superadmin']);
    $superadmin->assignRole('superadmin');

    $customer = User::factory()->create();
    $customer->assignRole('customer');

    $marketing = User::factory()->create();
    $marketing->assignRole('marketing');

    $this->postJson('/api/v1/analitics/frontend-errors', [
        'level' => 'error',
        'category' => 'vue_error',
        'message' => 'Simulated frontend chart render error',
        'url' => 'http://outo.test/pricing',
    ])->assertCreated();

    event(new Login('web', $superadmin, false));
    event(new Failed('web', $superadmin, ['email' => $superadmin->email]));

    $this->withoutVite()
        ->actingAs($customer)
        ->get(route('analitics.show', ['section' => 'cms-reports']))
        ->assertForbidden();

    $this->withoutVite()
        ->actingAs($marketing)
        ->get(route('analitics.show', ['section' => 'cms-reports']))
        ->assertOk();

    $this->withoutVite()
        ->actingAs($marketing)
        ->get(route('analitics.show', ['section' => 'system-reports']))
        ->assertForbidden();

    $this->withoutVite()
        ->actingAs($superadmin)
        ->get(route('analitics.show', ['section' => 'system-reports']))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('analitics/main')
            ->where('section.slug', 'system-reports')
            ->has('systemReports.logs')
            ->has('systemReports.userDirectory')
            ->has('systemReports.userActionsLogs'),
        );
});

test('admin and superadmin can export cms and system reports to excel and pdf while marketing is forbidden', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $marketing = User::factory()->create();
    $marketing->assignRole('marketing');

    $this->actingAs($marketing)
        ->get('/api/v1/analitics/cms-reports/export/excel')
        ->assertForbidden();

    $cmsExcel = $this->actingAs($admin)
        ->get('/api/v1/analitics/cms-reports/export/excel?scope=all_reports');
    $cmsExcel->assertOk();
    expect((string) $cmsExcel->headers->get('content-disposition'))->toContain('.xlsx');

    $cmsPdf = $this->actingAs($admin)
        ->get('/api/v1/analitics/cms-reports/export/pdf?scope=pages_summary');
    $cmsPdf->assertOk();
    expect((string) $cmsPdf->headers->get('content-type'))->toContain('application/pdf');

    $sysExcel = $this->actingAs($admin)
        ->get('/api/v1/analitics/system-reports/export/excel?category=user_actions');
    $sysExcel->assertOk();
    expect((string) $sysExcel->headers->get('content-disposition'))->toContain('.xlsx');

    $sysPdf = $this->actingAs($admin)
        ->get('/api/v1/analitics/system-reports/export/pdf?category=logs');
    $sysPdf->assertOk();
    expect((string) $sysPdf->headers->get('content-type'))->toContain('application/pdf');
});

test('telemetry captures browser gps permission, refresh, inspect element, and console input events accurately', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $visit = PublicVisitLog::query()->create([
        'page_slug' => 'home',
        'resolved_slug' => 'home',
        'ip_address' => '180.244.10.20',
        'ip_hash' => IpFingerprintHelper::hashIp('180.244.10.20'),
        'session_id' => 'sess-gps-1',
        'device_type' => 'desktop',
        'browser' => 'Chrome 126',
        'os' => 'Macintosh',
        'language' => 'id',
        'geo_source' => 'ip_fallback',
        'geo_permission' => 'prompt',
        'status_code' => 200,
        'visited_at' => now(),
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '180.244.10.20'])
        ->postJson('/api/v1/public/telemetry', [
            'slug' => 'home',
            'event_type' => 'location_granted',
            'target_label' => 'gps_accuracy_15m',
            'latitude' => -6.2088,
            'longitude' => 106.8456,
            'accuracy_meters' => 15,
            'geo_permission' => 'granted',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'session_id' => 'sess-gps-1',
        ])
        ->assertCreated()
        ->assertJsonPath('data.location.geo_source', 'browser_gps')
        ->assertJsonPath('data.location.country_code', 'ID');

    $visit->refresh();
    expect($visit->geo_source)->toBe('browser_gps');
    expect($visit->geo_permission)->toBe('granted');
    expect($visit->accuracy_meters)->toBe(15);
    expect($visit->latitude)->toBe(-6.2088);

    foreach ([
        ['event_type' => 'refresh', 'target_label' => 'navigation_reload'],
        ['event_type' => 'inspect_element', 'target_label' => 'shortcut_f12'],
        ['event_type' => 'console_input', 'target_label' => 'log: console test'],
    ] as $actionPayload) {
        $this->withServerVariables(['REMOTE_ADDR' => '180.244.10.20'])
            ->postJson('/api/v1/public/telemetry', [
                'slug' => 'home',
                ...$actionPayload,
                'locale' => 'id',
                'timezone' => 'Asia/Jakarta',
                'session_id' => 'sess-gps-1',
            ])
            ->assertCreated();
    }

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('analitics.show', ['section' => 'cms-reports']))
        ->assertOk()
        ->assertInertia(function (Assert $inertia): void {
            $allReports = collect($inertia->toArray()['props']['cmsReports']['allReports']);
            $gpsGroup = $allReports->firstWhere('geo_source', 'browser_gps');
            expect($gpsGroup)->not->toBeNull();
            expect($gpsGroup['accuracy_meters'])->toBe(15);
            expect($gpsGroup['actions_summary'])->toContain('refresh', 'inspect_element', 'console_input', 'location_granted');
            expect($gpsGroup['total_records'])->toBe(5);
        });
});

test('overview page aggregates real visits, registered vs guest visitors, durations, locations, and cms api calls', function () {
    $admin = User::factory()->create(['name' => 'Overview Admin']);
    $admin->assignRole('admin');

    $this->actingAs($admin)->getJson('/api/v1/cms/pages')->assertOk();

    PublicVisitLog::query()->create([
        'page_slug' => 'home',
        'resolved_slug' => 'home',
        'ip_address' => '180.244.10.21',
        'ip_hash' => IpFingerprintHelper::hashIp('180.244.10.21'),
        'user_id' => $admin->id,
        'device_type' => 'desktop',
        'browser' => 'Chrome 126',
        'os' => 'Macintosh',
        'language' => 'id',
        'country_code' => 'ID',
        'country_name' => 'Indonesia',
        'city' => 'Tulungagung',
        'latitude' => -8.065,
        'longitude' => 111.901,
        'geo_source' => 'browser_gps',
        'geo_permission' => 'granted',
        'status_code' => 200,
        'visited_at' => now(),
    ]);

    PublicVisitLog::query()->create([
        'page_slug' => 'about',
        'resolved_slug' => 'about',
        'ip_address' => '203.0.113.80',
        'ip_hash' => IpFingerprintHelper::hashIp('203.0.113.80'),
        'user_id' => null,
        'device_type' => 'mobile',
        'browser' => 'Safari 17',
        'os' => 'iPhone',
        'language' => 'en',
        'country_code' => 'US',
        'country_name' => 'United States',
        'city' => 'New York',
        'status_code' => 200,
        'visited_at' => now(),
    ]);

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('analitics.show', ['section' => 'overview']))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('analitics/main')
            ->where('section.slug', 'overview')
            ->where('overviewData.summaryStats.realHumanVisits', 2)
            ->where('overviewData.summaryStats.registeredRecords', 1)
            ->where('overviewData.summaryStats.guestRecords', 1)
            ->where('overviewData.summaryStats.cmsApiTotal', 1)
            ->has('overviewData.charts.trafficTrend.series')
            ->has('overviewData.charts.visitorAuthSplit.series')
            ->has('overviewData.charts.cmsApiEndpoints.series', 1)
            ->has('overviewData.charts.accessLocations.series', 2),
        );
});

test('overview page handles empty visit logs with existing page events without eloquent collection merge failure', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    PublicPageEvent::query()->create([
        'slug' => 'home',
        'event_type' => 'click',
        'target_label' => 'hero_cta',
        'ip_address' => '203.0.113.99',
        'ip_hash' => IpFingerprintHelper::hashIp('203.0.113.99'),
        'user_id' => $admin->id,
        'device_type' => 'desktop',
        'browser' => 'Chrome 159',
        'os' => 'macOS',
        'locale' => 'id',
        'country_code' => 'ID',
        'country_name' => 'Indonesia',
        'city' => 'Kediri',
        'geo_source' => 'browser_gps',
        'geo_permission' => 'granted',
        'duration_ms' => 4200,
        'scroll_depth' => 65,
    ]);

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('analitics.show', ['section' => 'overview']))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('analitics/main')
            ->where('section.slug', 'overview')
            ->where('overviewData.summaryStats.totalVisits', 0)
            ->where('overviewData.summaryStats.registeredRecords', 1)
            ->has('overviewData.charts.accessLocations.series', 1)
            ->has('overviewData.charts.behaviorActions.series', 1),
        );
});

test('batch telemetry endpoint persists buffered events and geo hierarchy metadata', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '180.244.10.55'])
        ->postJson('/api/v1/public/telemetry/batch', [
            'events' => [
                [
                    'slug' => 'home',
                    'event_type' => 'page_view',
                    'target_label' => 'public_view:/home',
                    'timezone' => 'Asia/Jakarta',
                    'locale' => 'id',
                    'session_id' => 'batch-sess-1',
                    'occurred_at' => now()->subMinutes(4)->toISOString(),
                ],
                [
                    'slug' => 'home',
                    'event_type' => 'scroll',
                    'scroll_depth' => 75,
                    'duration_ms' => 18500,
                    'timezone' => 'Asia/Jakarta',
                    'locale' => 'id',
                    'session_id' => 'batch-sess-1',
                    'occurred_at' => now()->subMinutes(2)->toISOString(),
                ],
                [
                    'slug' => 'home',
                    'event_type' => 'tab_hidden',
                    'target_label' => 'visibility_hidden',
                    'duration_ms' => 25000,
                    'timezone' => 'Asia/Jakarta',
                    'locale' => 'id',
                    'session_id' => 'batch-sess-1',
                    'occurred_at' => now()->toISOString(),
                ],
            ],
        ])
        ->assertCreated()
        ->assertJsonPath('data.recorded', true)
        ->assertJsonPath('data.count', 3)
        ->assertJsonPath('data.location.continent', 'Asia')
        ->assertJsonPath('data.location.country_code', 'ID');

    expect(PublicPageEvent::query()->where('session_id', 'batch-sess-1')->count())->toBe(3);
});

test('tracking records exposes country, os, time breakdowns and supports geo hierarchy filtering and exports', function () {
    $superadmin = User::factory()->create(['name' => 'Geo Superadmin']);
    $superadmin->assignRole('superadmin');

    PublicVisitLog::query()->create([
        'page_slug' => 'home',
        'resolved_slug' => 'home',
        'ip_address' => '180.244.10.77',
        'ip_hash' => IpFingerprintHelper::hashIp('180.244.10.77'),
        'user_id' => $superadmin->id,
        'device_type' => 'desktop',
        'browser' => 'Chrome 159',
        'os' => 'Macintosh',
        'language' => 'id',
        'continent' => 'Asia',
        'country_code' => 'ID',
        'country_name' => 'Indonesia',
        'region_name' => 'East Java',
        'city' => 'Kediri',
        'district' => 'Mojoroto',
        'village' => 'Sukorame',
        'latitude' => -7.8166,
        'longitude' => 112.0114,
        'geo_source' => 'browser_gps',
        'geo_permission' => 'granted',
        'status_code' => 200,
        'visited_at' => now(),
    ]);

    PublicVisitLog::query()->create([
        'page_slug' => 'pricing',
        'resolved_slug' => 'pricing',
        'ip_address' => '203.0.113.88',
        'ip_hash' => IpFingerprintHelper::hashIp('203.0.113.88'),
        'user_id' => null,
        'device_type' => 'mobile',
        'browser' => 'Safari 18',
        'os' => 'iOS',
        'language' => 'en',
        'continent' => 'Europe',
        'country_code' => 'FR',
        'country_name' => 'France',
        'region_name' => 'Ile-de-France',
        'city' => 'Paris',
        'latitude' => 48.8566,
        'longitude' => 2.3522,
        'geo_source' => 'ip_geo',
        'status_code' => 200,
        'visited_at' => now(),
    ]);

    $this->withoutVite()
        ->actingAs($superadmin)
        ->get(route('analitics.show', ['section' => 'tracking-records']))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('analitics/main')
            ->where('section.slug', 'tracking-records')
            ->has('trackingRecords.mapPoints', 2)
            ->has('trackingRecords.countryBreakdown', 2)
            ->has('trackingRecords.osBreakdown', 2)
            ->has('trackingRecords.timeBreakdown')
            ->has('trackingRecords.countryChart.series', 2)
            ->has('trackingRecords.osChart.series', 2)
            ->has('trackingRecords.timeChart.series'),
        );

    $this->actingAs($superadmin)
        ->getJson('/api/v1/analitics/tracking-records?continent=Asia&country=Indonesia&city=Kediri')
        ->assertOk()
        ->assertJsonCount(1, 'data.mapPoints')
        ->assertJsonPath('data.mapPoints.0.district', 'Mojoroto')
        ->assertJsonPath('data.mapPoints.0.village', 'Sukorame');

    $this->actingAs($superadmin)
        ->get('/api/v1/analitics/tracking-records/export/excel?scope=countries')
        ->assertOk();

    $this->actingAs($superadmin)
        ->get('/api/v1/analitics/tracking-records/export/pdf?scope=visit_time')
        ->assertOk();
});

test('superadmin can configure periodic telemetry flush duration and shares it via inertia', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->patchJson('/api/v1/system/public-settings', [
            'tracking_enabled' => true,
            'telemetry_batching_enabled' => true,
            'telemetry_flush_interval_seconds' => 180,
            'telemetry_idle_timeout_seconds' => 45,
        ])
        ->assertOk()
        ->assertJsonPath('data.telemetry_flush_interval_seconds', 180)
        ->assertJsonPath('data.telemetry_idle_timeout_seconds', 45);

    $this->withoutVite()
        ->actingAs($superadmin)
        ->get(route('analitics.show', ['section' => 'overview']))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->where('telemetry.flush_interval_seconds', 180)
            ->where('telemetry.idle_timeout_seconds', 45)
            ->where('telemetry.batching_enabled', true),
        );
});
