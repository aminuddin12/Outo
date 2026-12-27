<?php

use App\Models\Cms\CmsPresentationAssignment;
use App\Models\Cms\CmsPresentationProfile;
use App\Models\Cms\CmsPresentationRevision;
use App\Models\Cms\PublicPage;
use App\Models\System\ApiPlatform;
use App\Models\User\Permission;
use App\Models\User\Role;
use App\Models\User\User;
use App\Services\Cms\PublicRenderResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

function makePresentationAdmin(): User
{
    $role = Role::query()->firstOrCreate([
        'name' => 'presentation-admin',
        'guard_name' => 'web',
    ]);
    $manage = Permission::query()->firstOrCreate([
        'name' => 'cms.presentation.manage',
        'guard_name' => 'web',
    ]);
    $publish = Permission::query()->firstOrCreate([
        'name' => 'cms.presentation.publish',
        'guard_name' => 'web',
    ]);
    $role->givePermissionTo([$manage, $publish]);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function makeRenderPlatformHeaders(): array
{
    $secret = 'sk_live_test_render_resolver_secret';
    $platform = ApiPlatform::query()->create([
        'identifier' => 'render-resolver-client-'.uniqid(),
        'name' => 'Render Resolver Client',
        'public_key' => 'pk_live_test_render_'.uniqid(),
        'secret_hash' => Hash::make($secret),
        'scopes' => [ApiPlatform::CONTENT_READ_SCOPE],
        'rate_limit_per_minute' => 60,
    ]);

    return [
        'X-Public-Key' => $platform->public_key,
        'X-Secret-Key' => $secret,
    ];
}

test('public render resolver returns presentation + content for published page', function () {
    $admin = makePresentationAdmin();
    $headers = makeRenderPlatformHeaders();

    $profile = CmsPresentationProfile::query()->create([
        'profile_key' => 'test-site-profile',
        'name' => 'Test Site Profile',
        'scope' => 'site',
        'default_values' => [],
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    $revision = CmsPresentationRevision::query()->create([
        'profile_id' => $profile->id,
        'revision_number' => 1,
        'schema_version' => 1,
        'snapshot' => [
            'theme' => ['color_scheme' => 'light'],
            'layout' => ['container' => 'wide', 'density' => 'comfortable'],
            'navigation' => ['header_variant' => 'brand_centered'],
        ],
        'checksum' => hash('sha256', json_encode([
            'theme' => ['color_scheme' => 'light'],
            'layout' => ['container' => 'wide', 'density' => 'comfortable'],
            'navigation' => ['header_variant' => 'brand_centered'],
        ])),
        'change_note' => 'Initial',
        'created_by' => $admin->id,
    ]);

    $profile->active_revision_id = $revision->id;
    $profile->save();

    CmsPresentationAssignment::query()->create([
        'target_type' => 'site',
        'target_id' => null,
        'profile_id' => $profile->id,
        'pinned_revision_id' => $revision->id,
        'assigned_by' => $admin->id,
    ]);

    PublicPage::query()->create([
        'slug' => 'test-page',
        'title' => 'Test Page',
        'status' => 'published',
        'is_published' => true,
        'is_nav_visible' => false,
        'created_by' => $admin->id,
        'updated_by' => $admin->id,
    ]);

    Cache::flush();

    $this->getJson('/api/v1/public/pages/test-page', $headers)
        ->assertOk()
        ->assertJsonPath('data.schema_version', 1)
        ->assertJsonPath('meta.presentation.theme.color_scheme', 'light')
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'schema_version',
                'page',
                'sections',
                'tags',
                'media',
            ],
            'errors',
            'meta' => [
                'timestamp',
                'schema_version',
                'presentation_revision',
                'content_revision',
                'locale',
                'fallback_locale',
                'presentation' => [
                    'theme',
                    'layout',
                    'navigation',
                    'content',
                    'motion',
                    'accessibility',
                ],
                'content' => [
                    'slug', 'title', 'description', 'seo', 'tags', 'sections',
                ],
            ],
        ]);
});

test('public render resolver uses only active revision, not draft', function () {
    $admin = makePresentationAdmin();
    $headers = makeRenderPlatformHeaders();

    $profile = CmsPresentationProfile::query()->create([
        'profile_key' => 'test-draft-profile',
        'name' => 'Test Draft Profile',
        'scope' => 'site',
        'default_values' => [],
        'is_active' => true,
        'created_by' => $admin->id,
    ]);

    $active = CmsPresentationRevision::query()->create([
        'profile_id' => $profile->id,
        'revision_number' => 1,
        'schema_version' => 1,
        'snapshot' => ['theme' => ['color_scheme' => 'light']],
        'checksum' => hash('sha256', json_encode(['theme' => ['color_scheme' => 'light']])),
        'change_note' => 'Active',
        'created_by' => $admin->id,
    ]);

    $draft = CmsPresentationRevision::query()->create([
        'profile_id' => $profile->id,
        'revision_number' => 2,
        'schema_version' => 1,
        'snapshot' => ['theme' => ['color_scheme' => 'dark']],
        'checksum' => hash('sha256', json_encode(['theme' => ['color_scheme' => 'dark']])),
        'change_note' => 'Draft',
        'created_by' => $admin->id,
    ]);

    $profile->active_revision_id = $active->id;
    $profile->draft_revision_id = $draft->id;
    $profile->save();

    CmsPresentationAssignment::query()->create([
        'target_type' => 'site',
        'target_id' => null,
        'profile_id' => $profile->id,
        'pinned_revision_id' => $active->id,
        'assigned_by' => $admin->id,
    ]);

    PublicPage::query()->create([
        'slug' => 'test-draft-page',
        'title' => 'Test Draft Page',
        'status' => 'published',
        'is_published' => true,
        'is_nav_visible' => false,
        'created_by' => $admin->id,
        'updated_by' => $admin->id,
    ]);

    Cache::flush();

    $response = $this->getJson('/api/v1/public/pages/test-draft-page', $headers)
        ->assertOk()
        ->assertJsonPath('meta.presentation.theme.color_scheme', 'light');

    expect($response->json('meta.presentation.theme.color_scheme'))->not->toBe('dark');
});

test('public web pages fall back cleanly when presentation tables do not exist and preserve seo tracking', function () {
    Schema::dropIfExists('cms_presentation_assignments');

    $this->withoutVite()
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/main')
            ->where('page.slug', 'home')
            ->has('page.seo.tracking')
            ->has('page.seo.og'),
        );

    $this->artisan('migrate', [
        '--path' => 'database/migrations/2026_12_19_000003_create_cms_presentation_assignments_table.php',
    ])->assertExitCode(0);
});

test('public render resolver invalidateAll increments cache version safely without getKeys', function () {
    $resolver = app(PublicRenderResolver::class);

    $resolver->invalidateAll();

    $this->withoutVite()
        ->get(route('home'))
        ->assertOk();
});
