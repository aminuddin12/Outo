<?php

use App\Models\Cms\PublicAdSlot;
use App\Models\System\BlockedIp;
use App\Models\User\User;
use App\Models\User\UserPanelLayout;
use App\Settings\SecuritySettings;
use Inertia\Testing\AssertableInertia as Assert;

test('main panel group sits below cms with Auth badge and contains expected menus', function () {
    $user = User::factory()->create();

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get(route('main.show', ['section' => 'pages']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('main/main')
            ->where('navigation.main.2.label', 'Main Panel')
            ->where('navigation.main.2.badge', 'Auth')
            ->where('navigation.main.2.items.0.title', 'Pages')
            ->where('navigation.main.2.items.1.title', 'Layouts')
            ->where('navigation.main.2.items.2.title', 'Modules')
            ->where('navigation.main.2.items.3.title', 'Automation')
            ->where('navigation.main.2.items.4.title', 'Components')
            ->has('navigation.main.2.items', 5),
        );
});

test('single main page renders distinct layout variants algorithmic banners and real chart datasets', function (string $slug, string $expectedTitle, string $expectedLayoutVariant) {
    $user = User::factory()->create();

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get(route('main.show', ['section' => $slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('main/main')
            ->where('section.slug', $slug)
            ->where('section.title', $expectedTitle)
            ->where('section.layoutVariant', $expectedLayoutVariant)
            ->has('section.systemBanners')
            ->has('section.dataSources.catalog', 5)
            ->where('section.dataSources.datasets.security_incidents.chart.hasData', false)
            ->where('section.dataSources.datasets.security_incidents.chart.series', [])
            ->has('section.highlights', 3)
            ->has('section.chart.series', 5)
            ->has('section.table.rows', 4)
            ->where('userLayout.section_slug', $slug)
            ->where('userLayout.is_customized', false)
            ->has('userLayout.widgets', 4),
        );
})->with([
    ['pages', 'Pages', 'pages'],
    ['layouts', 'Layouts', 'layouts'],
    ['modules', 'Modules', 'modules'],
    ['automation', 'Automation', 'automation'],
    ['components', 'Components', 'components'],
]);

test('algorithmic system banners emit danger warning info and success tones based on database state', function () {
    $user = User::factory()->create();
    $settings = app(SecuritySettings::class);
    $settings->anti_bot_enabled = false;
    $settings->save();

    BlockedIp::query()->create([
        'ip_address' => '203.0.113.99',
        'reason' => 'bot_user_agent',
        'hit_count' => 2,
        'is_permanent' => false,
        'blocked_until' => now()->addHour(),
        'last_seen_at' => now(),
    ]);

    PublicAdSlot::query()->firstOrFail()->update(['impressions_count' => 25]);

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get(route('main.show', ['section' => 'pages']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('section.systemBanners.0.tone', 'danger')
            ->where('section.systemBanners.1.tone', 'warning')
            ->where('section.dataSources.datasets.security_incidents.chart.hasData', true)
            ->where('section.dataSources.datasets.ad_performance.chart.hasData', true),
        );
});

test('authenticated user can customize cards charts and editor widgets while banners remain locked', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA)
        ->putJson('/api/v1/main/layouts/pages', [
            'widgets' => [
                ['id' => 'banner', 'type' => 'banner', 'title' => 'Banner', 'visible' => true, 'order' => 1, 'colSpan' => 12, 'size' => 'compact', 'variant' => 'info'],
            ],
        ])
        ->assertStatus(422);

    $customWidgets = [
        ['id' => 'chart', 'type' => 'chart', 'title' => 'Ad Reach', 'visible' => true, 'order' => 1, 'colSpan' => 8, 'size' => 'tall', 'variant' => 'donut', 'dataSource' => 'ad_performance'],
        ['id' => 'custom-editor', 'type' => 'editor', 'title' => 'News Composer', 'visible' => true, 'order' => 2, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'article', 'dataSource' => 'section_overview'],
        ['id' => 'kpis', 'type' => 'kpi_cards', 'title' => 'Key Metrics', 'visible' => true, 'order' => 3, 'colSpan' => 4, 'size' => 'compact', 'variant' => 'bordered-left', 'cardShape' => 'pill', 'cardGroup' => 'Security', 'maxItems' => 2, 'cardOrder' => ['Blocked Requests', 'Active Blocked IPs'], 'dataSource' => 'security_incidents'],
        ['id' => 'table', 'type' => 'table', 'title' => 'Data Table', 'visible' => false, 'order' => 4, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'default', 'dataSource' => 'section_overview'],
        ['id' => 'cards', 'type' => 'feature_cards', 'title' => 'Capability Cards', 'visible' => true, 'order' => 5, 'colSpan' => 12, 'size' => 'normal', 'variant' => 'quad', 'cardShape' => 'square', 'cardGroup' => 'Localization', 'maxItems' => 4, 'dataSource' => 'seo_localization'],
    ];

    $this->actingAs($userA)
        ->putJson('/api/v1/main/layouts/pages', [
            'layout_mode' => 'grid',
            'columns' => 12,
            'density' => 'compact',
            'widgets' => $customWidgets,
        ])
        ->assertOk()
        ->assertJsonPath('data.is_customized', true)
        ->assertJsonPath('data.widgets.0.variant', 'donut')
        ->assertJsonPath('data.widgets.1.type', 'editor')
        ->assertJsonPath('data.widgets.2.cardShape', 'pill')
        ->assertJsonPath('data.widgets.2.cardGroup', 'Security')
        ->assertJsonPath('data.widgets.2.maxItems', 2);

    $this->withoutVite()
        ->actingAs($userA)
        ->get(route('main.show', ['section' => 'pages']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('userLayout.is_customized', true)
            ->where('userLayout.widgets.1.type', 'editor')
            ->where('userLayout.widgets.2.cardShape', 'pill'),
        );

    $this->withoutVite()
        ->actingAs($userB)
        ->get(route('main.show', ['section' => 'pages']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('userLayout.is_customized', false)
            ->where('userLayout.widgets.0.id', 'kpis'),
        );

    $this->actingAs($userA)
        ->deleteJson('/api/v1/main/layouts/pages')
        ->assertOk()
        ->assertJsonPath('data.is_customized', false);

    expect(
        UserPanelLayout::query()
            ->forUser($userA)
            ->forSection('pages')
            ->exists(),
    )->toBeFalse();
});

test('main root redirects to pages and invalid section returns not found', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get('/main')
        ->assertRedirect('/main/pages');

    $this
        ->actingAs($user)
        ->get('/main/users')
        ->assertNotFound();
});

test('guests cannot access main panel routes or layout api', function () {
    $this->get('/main/pages')->assertRedirect(route('login'));
    $this->getJson('/api/v1/main/layouts/pages')->assertUnauthorized();
});
