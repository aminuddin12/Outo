<?php

use App\Models\User\User;
use Inertia\Testing\AssertableInertia as Assert;

test('cms group is labeled CMS with Public badge between platform and main panel', function () {
    $user = User::factory()->create();

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get(route('cms.show', ['module' => 'pages']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cms/Wireframe')
            ->where('navigation.main.0.label', 'Platform')
            ->where('navigation.main.1.label', 'CMS')
            ->where('navigation.main.1.badge', 'Public')
            ->where('navigation.main.1.items.0.title', 'Pages')
            ->where('navigation.main.1.items.1.title', 'Sections')
            ->where('navigation.main.1.items.2.title', 'Articles & News')
            ->where('navigation.main.1.items.3.title', 'Services')
            ->where('navigation.main.1.items.4.title', 'Media Library')
            ->where('navigation.main.1.items.5.title', 'Categories & Tags')
            ->where('navigation.main.2.label', 'Main Panel')
            ->where('navigation.main.2.badge', 'Auth')
            ->where('navigation.main.3.label', 'Site Configuration'),
        );
});

test('all cms wireframe pages render tailored module definitions', function (string $moduleSlug, string $expectedTitle) {
    $user = User::factory()->create();

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get(route('cms.show', ['module' => $moduleSlug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cms/Wireframe')
            ->where('module.slug', $moduleSlug)
            ->where('module.title', $expectedTitle)
            ->has('module.summaryCards', 3)
            ->has('module.workspace.columns'),
        );
})->with([
    ['pages', 'Pages'],
    ['sections', 'Sections'],
    ['articles', 'Articles & News'],
    ['services', 'Services'],
    ['media', 'Media Library'],
    ['taxonomies', 'Categories & Tags'],
]);

test('cms root redirects to pages wireframe and unknown module returns not found', function () {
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

test('guests are redirected to login for cms wireframe pages', function () {
    $this->get('/cms/pages')->assertRedirect(route('login'));
});
