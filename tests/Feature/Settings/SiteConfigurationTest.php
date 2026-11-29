<?php

use App\Models\User\User;
use Inertia\Testing\AssertableInertia as Assert;

test('site configuration pages render with complete sub-navigation items', function (string $section, string $expectedComponent) {
    $user = User::factory()->create();

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get('/cp-settings/'.$section)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($expectedComponent)
            ->where('navigation.subNavigation.title', 'Site Configuration')
            ->has('navigation.subNavigation.items', 8),
        );
})->with([
    ['appearance', 'cp-settings/Appearance'],
    ['language', 'cp-settings/Language'],
    ['security', 'cp-settings/Security'],
    ['api', 'cp-settings/Api'],
    ['developer', 'cp-settings/Developer'],
    ['third-party', 'cp-settings/ThirdParty'],
    ['ads-slot', 'cp-settings/AdsSlot'],
]);
