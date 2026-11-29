<?php

use App\Models\User\User;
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

test('single main page renders distinct layout variants for each main panel route', function (string $slug, string $expectedTitle, string $expectedLayoutVariant) {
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
            ->has('section.highlights', 3)
            ->has('section.chart.series', 5)
            ->has('section.table.rows', 4),
        );
})->with([
    ['pages', 'Pages', 'pages'],
    ['layouts', 'Layouts', 'layouts'],
    ['modules', 'Modules', 'modules'],
    ['automation', 'Automation', 'automation'],
    ['components', 'Components', 'components'],
]);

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

test('guests cannot access main panel routes', function () {
    $this->get('/main/pages')->assertRedirect(route('login'));
});
