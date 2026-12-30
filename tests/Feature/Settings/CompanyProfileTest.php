<?php

use App\Models\System\CompanyProfile;
use App\Models\System\NavigationItem;
use App\Models\User\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('company profile settings page is displayed for authenticated users', function () {
    $user = User::factory()->create();

    $response = $this
        ->withoutVite()
        ->actingAs($user)
        ->get(route('cp-settings.edit'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cp-settings/main')
            ->where('module', 'company-profile')
            ->has('companyProfile')
            ->missing('companyProfile.id')
            ->where('companyProfile.is_configured', false)
            ->has('options.industries')
            ->has('options.companySizes')
            ->has('options.currencies')
            ->has('options.timezones')
            ->where('navigation.main.0.label', 'Platform')
            ->where('navigation.main.0.items.0.title', 'Dashboard')
            ->where('navigation.main.0.items.0.href', '/dashboard')
            ->where('navigation.main.1.label', 'CMS')
            ->where('navigation.main.1.badge', 'Public')
            ->where('navigation.main.2.label', 'Main Panel')
            ->where('navigation.main.2.badge', 'Auth')
            ->where('navigation.main.3.label', 'Site Configuration')
            ->where('navigation.main.3.items.0.title', 'Company')
            ->where('navigation.main.3.items.0.href', '/cp-settings')
            ->where('navigation.main.3.items.1.title', 'Appearance')
            ->where('navigation.main.3.items.2.title', 'Language')
            ->where('navigation.main.3.items.3.title', 'Security')
            ->where('navigation.main.3.items.4.title', 'API')
            ->where('navigation.main.3.items.5.title', 'Developer')
            ->where('navigation.main.3.items.6.title', '3rd Party')
            ->where('navigation.main.3.items.7.title', 'Ads Slot')
            ->has('navigation.main.3.items', 8)
            ->missing('navigation.main.3.items.0.id')
            ->missing('navigation.main.3.items.0.permission')
            ->where('navigation.subNavigation.title', 'Site Configuration')
            ->where('navigation.subNavigation.items.0.title', 'Company')
            ->where('navigation.subNavigation.items.0.href', '/cp-settings')
            ->has('navigation.subNavigation.items', 8),
        );
});

test('account settings pages receive only settings sub-navigation context', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Profile')
            ->where('navigation.subNavigation.title', 'Settings')
            ->where('navigation.subNavigation.items.0.title', 'Profile')
            ->where('navigation.subNavigation.items.1.title', 'Security')
            ->where('navigation.subNavigation.items.2.title', 'Appearance')
            ->has('navigation.subNavigation.items', 3),
        );
});

test('guests do not receive navigation metadata in shared page props', function () {
    $this
        ->withoutVite()
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation', null),
        );
});

test('guests cannot access company profile settings', function () {
    $response = $this->get(route('cp-settings.edit'));

    $response->assertRedirect(route('login'));
});

test('dynamic navigation filters items by authorization and reflects database records', function () {
    $user = User::factory()->create();
    $admin = User::factory()->create();

    Gate::define('manage-domains', fn (User $actor): bool => $actor->is($admin));

    NavigationItem::create([
        'section' => 'main',
        'group_key' => 'site_configuration',
        'group_label' => 'Site Configuration',
        'group_order' => 4,
        'title' => 'Domain Settings',
        'href' => '/domain-settings',
        'icon' => 'Globe',
        'is_external' => false,
        'permission' => 'manage-domains',
        'is_active' => true,
        'sort_order' => 9,
    ]);

    $this
        ->withoutVite()
        ->actingAs($user)
        ->get(route('cp-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('navigation.main.3.items', 8),
        );

    $this
        ->withoutVite()
        ->actingAs($admin)
        ->get(route('cp-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('navigation.main.3.items', 9)
            ->where('navigation.main.3.items.8.title', 'Domain Settings')
            ->where('navigation.main.3.items.8.href', '/domain-settings')
            ->where('navigation.main.3.items.8.iconName', 'Globe'),
        );
});

test('company profile can be created and updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('cp-settings.update'), [
            'company_name' => 'Outo Technologies',
            'legal_name' => 'PT Outo Teknologi Nusantara',
            'industry' => 'technology',
            'company_size' => '11-50',
            'registration_number' => 'REG-2026-88',
            'tax_id' => '01.234.567.8-901.000',
            'email' => 'Hello@Outo.test',
            'phone' => '+62 21 555 0100',
            'website' => 'https://outo.test',
            'address' => 'Jl. Sudirman No. 10',
            'city' => 'Jakarta',
            'state' => 'DKI Jakarta',
            'postal_code' => '12190',
            'country' => 'Indonesia',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'idr',
            'description' => 'Building modern business automation tools.',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('cp-settings.edit'));

    $profile = CompanyProfile::forUser($user)->first();

    expect($profile)->not->toBeNull()
        ->and($profile->company_name)->toBe('Outo Technologies')
        ->and($profile->email)->toBe('hello@outo.test')
        ->and($profile->currency)->toBe('IDR')
        ->and($profile->timezone)->toBe('Asia/Jakarta');
});

test('company logo can be uploaded and removed', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $logo = UploadedFile::fake()->image('logo.png', 200, 200);

    $this
        ->actingAs($user)
        ->patch(route('cp-settings.update'), [
            'company_name' => 'Outo Studio',
            'logo' => $logo,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('cp-settings.edit'));

    $profile = CompanyProfile::forUser($user)->firstOrFail();
    expect($profile->logo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($profile->logo_path);

    $storedPath = $profile->logo_path;

    $this
        ->actingAs($user)
        ->patch(route('cp-settings.update'), [
            'company_name' => 'Outo Studio',
            'remove_logo' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('cp-settings.edit'));

    expect($profile->refresh()->logo_path)->toBeNull();
    Storage::disk('public')->assertMissing($storedPath);
});

test('company name is required when updating company profile', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('cp-settings.edit'))
        ->patch(route('cp-settings.update'), [
            'company_name' => '',
            'website' => 'not-a-valid-url',
        ]);

    $response
        ->assertSessionHasErrors(['company_name', 'website'])
        ->assertRedirect(route('cp-settings.edit'));
});
