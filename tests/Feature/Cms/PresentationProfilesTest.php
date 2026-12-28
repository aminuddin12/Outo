<?php

use App\Models\Cms\CmsLayoutConfig;
use App\Models\Cms\CmsNavigation;
use App\Models\Cms\CmsPresentationAssignment;
use App\Models\Cms\CmsPresentationProfile;
use App\Models\Cms\CmsPresentationRevision;
use App\Models\User\Permission;
use App\Models\User\Role;
use App\Models\User\User;
use App\Services\Cms\PresentationLegacyAdapter;
use App\Services\Cms\PresentationSchemaRegistry;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

function makePresentationManager(): User
{
    $role = Role::query()->firstOrCreate([
        'name' => 'presentation-manager',
        'guard_name' => 'web',
    ]);
    $permission = Permission::query()->firstOrCreate([
        'name' => 'cms.presentation.manage',
        'guard_name' => 'web',
    ]);
    $role->givePermissionTo($permission);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function makePresentationPublisher(): User
{
    $role = Role::query()->firstOrCreate([
        'name' => 'presentation-publisher',
        'guard_name' => 'web',
    ]);
    $managePerm = Permission::query()->firstOrCreate([
        'name' => 'cms.presentation.manage',
        'guard_name' => 'web',
    ]);
    $publishPerm = Permission::query()->firstOrCreate([
        'name' => 'cms.presentation.publish',
        'guard_name' => 'web',
    ]);
    $role->givePermissionTo([$managePerm, $publishPerm]);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('presentation profiles migration creates tables with correct columns', function () {
    $this->artisan('migrate', ['--path' => 'database/migrations/2026_12_19_000001_create_cms_presentation_profiles_table.php'])
        ->assertExitCode(0);

    expect(Schema::hasTable('cms_presentation_profiles'))->toBeTrue();
    expect(Schema::hasTable('cms_presentation_revisions'))->toBeTrue();
    expect(Schema::hasTable('cms_presentation_assignments'))->toBeTrue();

    $columns = Schema::getColumnListing('cms_presentation_profiles');
    expect($columns)->toContain('profile_key');
    expect($columns)->toContain('name');
    expect($columns)->toContain('scope');
    expect($columns)->toContain('default_values');
    expect($columns)->toContain('is_active');
    expect($columns)->toContain('draft_revision_id');
    expect($columns)->toContain('active_revision_id');
    expect($columns)->toContain('created_by');
    expect($columns)->toContain('updated_by');

    $revColumns = Schema::getColumnListing('cms_presentation_revisions');
    expect($revColumns)->toContain('profile_id');
    expect($revColumns)->toContain('revision_number');
    expect($revColumns)->toContain('schema_version');
    expect($revColumns)->toContain('snapshot');
    expect($revColumns)->toContain('checksum');
    expect($revColumns)->toContain('change_note');
    expect($revColumns)->toContain('created_by');

    $assignColumns = Schema::getColumnListing('cms_presentation_assignments');
    expect($assignColumns)->toContain('target_type');
    expect($assignColumns)->toContain('target_id');
    expect($assignColumns)->toContain('profile_id');
    expect($assignColumns)->toContain('pinned_revision_id');
    expect($assignColumns)->toContain('assigned_by');
});

test('presentation profiles migration rollback drops tables and permissions', function () {
    $migrationPaths = [
        'database/migrations/2026_12_19_000003_create_cms_presentation_assignments_table.php',
        'database/migrations/2026_12_19_000002_create_cms_presentation_revisions_table.php',
        'database/migrations/2026_12_19_000001_create_cms_presentation_profiles_table.php',
    ];

    foreach ($migrationPaths as $path) {
        $this->artisan('migrate:rollback', ['--path' => $path])
            ->assertExitCode(0);
    }

    expect(Schema::hasTable('cms_presentation_profiles'))->toBeFalse();
    expect(Schema::hasTable('cms_presentation_revisions'))->toBeFalse();
    expect(Schema::hasTable('cms_presentation_assignments'))->toBeFalse();

    foreach (array_reverse($migrationPaths) as $path) {
        $this->artisan('migrate', ['--path' => $path])
            ->assertExitCode(0);
    }
});

test('permission cms.presentation.manage required for presentation management', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/cms/settings/presentation/manifest')
        ->assertForbidden();

    $manager = makePresentationManager();

    $this->actingAs($manager)
        ->getJson('/api/v1/cms/settings/presentation/manifest')
        ->assertOk();
});

test('permission cms.presentation.publish separate from manage', function () {
    $manager = makePresentationManager();
    $publisher = makePresentationPublisher();

    $profile = CmsPresentationProfile::query()->create([
        'profile_key' => 'publish-permission-check',
        'name' => 'Publish Permission Check',
        'scope' => 'site',
        'is_active' => true,
        'created_by' => $manager->id,
    ]);

    $revision = CmsPresentationRevision::query()->create([
        'profile_id' => $profile->id,
        'revision_number' => 1,
        'schema_version' => 1,
        'snapshot' => ['theme' => ['color_scheme' => 'light']],
        'checksum' => hash('sha256', json_encode(['theme' => ['color_scheme' => 'light']])),
        'change_note' => 'Draft v1',
        'created_by' => $manager->id,
    ]);

    $profile->draft_revision_id = $revision->id;
    $profile->save();

    $this->actingAs($manager)
        ->postJson('/api/v1/cms/settings/presentation/publish', [
            'profile_id' => $profile->id,
            'expected_revision' => 1,
        ])
        ->assertForbidden();

    $this->actingAs($publisher)
        ->postJson('/api/v1/cms/settings/presentation/publish', [
            'profile_id' => $profile->id,
            'expected_revision' => 1,
        ])
        ->assertOk()
        ->assertJsonPath('data.active_revision', 1);
});

test('presentation schema registry manifest returns valid structure', function () {
    $registry = app(PresentationSchemaRegistry::class);
    $manifest = $registry->getManifest();

    expect($manifest)->toHaveKeys(['schema_version', 'scopes', 'tokens']);
    expect($manifest['schema_version'])->toBe(PresentationSchemaRegistry::SCHEMA_VERSION);
    expect($manifest['scopes'])->toContain('site');
    expect($manifest['scopes'])->toContain('navigation');
    expect($manifest['tokens'])->toHaveKeys(['theme', 'layout', 'navigation', 'content', 'motion', 'accessibility']);
});

test('presentation schema registry validates snapshot size limit', function () {
    $registry = app(PresentationSchemaRegistry::class);

    $largeSnapshot = ['theme' => ['colors' => ['primary' => str_repeat('a', 60000)]]];

    $registry->validateSnapshot($largeSnapshot, 'site')
        ->assertFalse();
})->throws(ValidationException::class);

test('presentation schema registry validates token count limit', function () {
    $registry = app(PresentationSchemaRegistry::class);

    $manyTokens = [];
    for ($i = 0; $i < 250; $i++) {
        $manyTokens["token_{$i}"] = 'value';
    }

    $registry->validateSnapshot(['custom' => $manyTokens], 'site')
        ->assertFalse();
})->throws(ValidationException::class);

test('presentation schema registry validates contrast ratio', function () {
    $registry = app(PresentationSchemaRegistry::class);

    $colors = [
        'primary' => '#FFFFFF',
        'on_primary' => '#FFFFFF',
    ];

    $errors = $registry->validateContrast($colors);
    expect($errors)->not->toBeEmpty();
    expect($errors[0])->toContain('contrast ratio');
});

test('presentation schema registry accepts valid contrast', function () {
    $registry = app(PresentationSchemaRegistry::class);

    $colors = [
        'primary' => '#275DAD',
        'on_primary' => '#FFFFFF',
    ];

    $errors = $registry->validateContrast($colors);
    expect($errors)->toBeEmpty();
});

test('presentation schema registry rejects unsafe content', function () {
    $registry = app(PresentationSchemaRegistry::class);

    $snapshot = ['theme' => ['colors' => ['primary' => '<script>alert(1)</script>']]];

    $registry->validateSnapshot($snapshot, 'site')
        ->assertFalse();
})->throws(ValidationException::class);

test('legacy adapter maps public_rhythm to layout density and section gap', function () {
    CmsLayoutConfig::query()->where('module_key', 'pages')->delete();
    CmsLayoutConfig::query()->create([
        'module_key' => 'pages',
        'public_rhythm' => 'compact',
    ]);

    $adapter = app(PresentationLegacyAdapter::class);
    $sitePresentation = $adapter->getSitePresentation();

    expect($sitePresentation['layout']['density'])->toBe('compact');
    expect($sitePresentation['layout']['section_gap'])->toBe('small');
});

test('legacy adapter maps style_variant to navigation variants', function () {
    $navigation = CmsNavigation::query()->create([
        'name' => 'Test Nav',
        'slug' => 'test-nav',
        'scope' => 'header',
        'style_variant' => 'brand_centered',
        'is_active' => true,
    ]);

    $adapter = app(PresentationLegacyAdapter::class);
    $navPresentation = $adapter->getNavigationPresentation($navigation);

    expect($navPresentation['navigation']['header_variant'])->toBe('brand_centered');
    expect($navPresentation['navigation']['mobile_variant'])->toBe('drawer');
});

test('legacy adapter buildLegacyMappingReport returns correct structure', function () {
    CmsLayoutConfig::query()->where('module_key', 'pages')->delete();
    CmsLayoutConfig::query()->create([
        'module_key' => 'pages',
        'public_rhythm' => 'spacious',
    ]);

    CmsNavigation::query()->create([
        'name' => 'Main Navigation',
        'slug' => 'main-nav',
        'scope' => 'header',
        'style_variant' => 'brand_centered',
        'is_active' => true,
        'is_default' => true,
    ]);

    $adapter = app(PresentationLegacyAdapter::class);
    $report = $adapter->buildLegacyMappingReport();

    $mainNavMapping = collect($report['navigations'])->firstWhere('navigation_slug', 'main-nav');

    expect($report)->toHaveKeys(['public_rhythm', 'navigations', 'unmapped_count', 'unmapped_items', 'generated_at']);
    expect($report['public_rhythm']['legacy_value'])->toBe('spacious');
    expect($report['public_rhythm']['mapped_density'])->toBe('spacious');
    expect($mainNavMapping)->not->toBeNull();
    expect($mainNavMapping['navigation_slug'])->toBe('main-nav');
});

test('backfill presentation legacy command dry run reports mapping', function () {
    CmsLayoutConfig::query()->where('module_key', 'pages')->delete();
    CmsLayoutConfig::query()->create([
        'module_key' => 'pages',
        'public_rhythm' => 'default',
    ]);

    CmsNavigation::query()->create([
        'name' => 'Test Nav',
        'slug' => 'test-nav',
        'scope' => 'header',
        'style_variant' => 'brand_left',
        'is_active' => true,
    ]);

    $this->artisan('cms:backfill-presentation-legacy --pretend')
        ->expectsOutputToContain('Public Rhythm Mapping')
        ->expectsOutputToContain('Navigation Mappings')
        ->expectsOutputToContain('DRY RUN')
        ->assertExitCode(0);
});

test('cms presentation profile model relationships work', function () {
    $user = User::factory()->create();

    $profile = CmsPresentationProfile::query()->create([
        'profile_key' => 'test-profile',
        'name' => 'Test Profile',
        'scope' => 'site',
        'default_values' => ['theme' => ['color_scheme' => 'light']],
        'is_active' => true,
        'created_by' => $user->id,
    ]);

    $revision = CmsPresentationRevision::query()->create([
        'profile_id' => $profile->id,
        'revision_number' => 1,
        'schema_version' => 1,
        'snapshot' => ['theme' => ['color_scheme' => 'light']],
        'checksum' => hash('sha256', json_encode(['theme' => ['color_scheme' => 'light']])),
        'change_note' => 'Initial revision',
        'created_by' => $user->id,
    ]);

    $profile->draft_revision_id = $revision->id;
    $profile->active_revision_id = $revision->id;
    $profile->save();

    expect($profile->draftRevision->id)->toBe($revision->id);
    expect($profile->activeRevision->id)->toBe($revision->id);
    expect($profile->creator->id)->toBe($user->id);
    expect($profile->revisions->count())->toBe(1);
});

test('cms presentation assignment model relationships work', function () {
    $user = User::factory()->create();
    $profile = CmsPresentationProfile::query()->create([
        'profile_key' => 'test-assign-profile',
        'name' => 'Test Assign Profile',
        'scope' => 'site',
        'is_active' => true,
    ]);

    $assignment = CmsPresentationAssignment::query()->create([
        'target_type' => 'site',
        'target_id' => null,
        'profile_id' => $profile->id,
        'assigned_by' => $user->id,
    ]);

    expect($assignment->profile->id)->toBe($profile->id);
    expect($assignment->assigner->id)->toBe($user->id);
    expect($assignment->target_type)->toBe('site');
    expect($assignment->target_id)->toBeNull();
});
