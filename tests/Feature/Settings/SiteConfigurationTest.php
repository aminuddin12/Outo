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

test('api site configuration exposes the platform credential contract without secret values', function () {
    $user = User::factory()->create();

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get('/cp-settings/api')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cp-settings/Api')
            ->where('platformAccess.managementEndpoint', '/api/v1/system/api-platforms')
            ->where('platformAccess.contentEndpointTemplate', '/api/v1/public/pages/{slug}')
            ->where('platformAccess.credentialHeaders.0.environmentVariable', 'OUTO_PUBLIC_KEY')
            ->where('platformAccess.credentialHeaders.1.environmentVariable', 'OUTO_SECRET_KEY')
            ->where('platformAccess.secretDelivery', 'shown_once_on_create_and_rotation')
            ->where('platformAccess.availableScopes.0', 'cms.content.read'),
        );
});
