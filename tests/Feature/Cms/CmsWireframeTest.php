<?php

use App\Models\User\User;
use Inertia\Testing\AssertableInertia as Assert;

test('cms group is labeled CMS with Public badge and includes Navigation menu item', function () {
    $user = User::factory()->create();

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get(route('cms.show', ['module' => 'pages']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cms/Workspace')
            ->where('navigation.main.0.label', 'Platform')
            ->where('navigation.main.1.label', 'CMS')
            ->where('navigation.main.1.badge', 'Public')
            ->where('navigation.main.1.items.0.title', 'Pages')
            ->where('navigation.main.1.items.1.title', 'Sections')
            ->where('navigation.main.1.items.2.title', 'Articles & News')
            ->where('navigation.main.1.items.3.title', 'Services')
            ->where('navigation.main.1.items.4.title', 'Media Library')
            ->where('navigation.main.1.items.5.title', 'Categories & Tags')
            ->where('navigation.main.1.items.6.title', 'Navigation')
            ->where('navigation.main.2.label', 'Main Panel')
            ->where('navigation.main.2.badge', 'Auth')
            ->where('navigation.main.3.label', 'Site Configuration'),
        );
});

test('all cms modules render real database data and 4 kpi cards', function (string $moduleSlug, string $expectedTitle, bool $expectedShowTabs) {
    $user = User::factory()->create();

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get(route('cms.show', ['module' => $moduleSlug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cms/Workspace')
            ->where('module.slug', $moduleSlug)
            ->where('module.title', $expectedTitle)
            ->has('kpis', 4)
            ->where('layoutConfig.show_tabs', $expectedShowTabs)
            ->has('pages')
            ->has('sections')
            ->has('navigations'),
        );
})->with([
    ['pages', 'Pages', true],
    ['sections', 'Sections', false],
    ['navigation', 'Navigation & Footers', false],
    ['articles', 'Articles & News', true],
    ['services', 'Services', true],
    ['media', 'Media Library', false],
    ['taxonomies', 'Categories & Tags', false],
]);

test('cms root redirects to pages workspace and unknown module returns not found', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get('/cms')
        ->assertRedirect('/cms/pages');

    $this
        ->actingAs($user)
        ->get('/cms/unknown-module')
        ->assertNotFound();
});

test('guests are redirected to login for cms workspace pages', function () {
    $this->get('/cms/pages')->assertRedirect(route('login'));
});
