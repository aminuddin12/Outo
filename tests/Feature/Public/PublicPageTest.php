<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('home page renders dynamic public cms main entry instead of welcome', function () {
    $this
        ->withoutVite()
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/main')
            ->where('page.slug', 'home')
            ->where('navigation', null)
            ->has('site.navItems', 5)
            ->has('page.sections', 6)
            ->where('page.sections.0.type', 'hero')
            ->where('page.sections.1.type', 'features')
            ->where('page.sections.2.type', 'showcase')
            ->where('page.sections.3.type', 'articles')
            ->where('page.sections.4.type', 'faq')
            ->where('page.sections.5.type', 'cta'),
        );
});

test('public routes reuse single public/main page with tailored sections', function (string $slug, string $expectedFirstType) {
    $this
        ->withoutVite()
        ->get('/'.$slug)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/main')
            ->where('page.slug', $slug)
            ->where('page.sections.0.type', $expectedFirstType),
        );
})->with([
    ['services', 'hero'],
    ['articles', 'articles'],
    ['about', 'showcase'],
    ['contact', 'hero'],
]);

test('authenticated users visiting public pages still render public/main cleanly', function () {
    $user = User::factory()->create();

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/main')
            ->where('page.slug', 'home'),
        );
});
