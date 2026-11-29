<?php

use App\Models\Cms\PublicAdSlot;
use App\Models\System\PublicVisitLog;
use App\Models\User\User;
use App\Settings\PublicCmsSettings;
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
            ->has('site.navItems', 6)
            ->has('page.sections', 6)
            ->has('page.seo.title')
            ->has('page.seo.tracking')
            ->has('page.adSlots', 2)
            ->where('page.sections.0.type', 'hero')
            ->where('page.sections.1.type', 'features')
            ->where('page.sections.2.type', 'showcase')
            ->where('page.sections.3.type', 'articles')
            ->where('page.sections.4.type', 'faq')
            ->where('page.sections.5.type', 'cta'),
        );

    expect(PublicVisitLog::query()->where('resolved_slug', 'home')->exists())->toBeTrue();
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
    ['promo', 'hero'],
    ['services', 'hero'],
    ['articles', 'articles'],
    ['about', 'showcase'],
    ['contact', 'hero'],
]);

test('default root route renders promo page when configured in public cms settings', function () {
    $settings = app(PublicCmsSettings::class);
    $settings->default_entry_slug = 'promo';
    $settings->default_entry_mode = 'render';
    $settings->save();

    $this
        ->withoutVite()
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/main')
            ->where('page.slug', 'promo')
            ->where('site.defaultEntrySlug', 'promo'),
        );
});

test('default root route redirects to promo when default entry mode is redirect', function () {
    $settings = app(PublicCmsSettings::class);
    $settings->default_entry_slug = 'promo';
    $settings->default_entry_mode = 'redirect';
    $settings->save();

    $this
        ->get(route('home'))
        ->assertRedirect('/promo');
});

test('sitemap xml returns valid sitemap listing published public pages', function () {
    $response = $this->get(route('public.sitemap'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/xml');
    expect($response->getContent())->toContain('<urlset');
    expect($response->getContent())->toContain('/promo');
    expect($response->getContent())->toContain('/services');
});

test('ad slot click increments counter and redirects to target url', function () {
    $slot = PublicAdSlot::query()->firstOrFail();

    $this
        ->get(route('public.ad.visit', $slot))
        ->assertRedirect($slot->target_url);

    expect($slot->refresh()->clicks_count)->toBe(1);
});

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
