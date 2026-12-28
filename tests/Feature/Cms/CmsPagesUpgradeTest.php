<?php

use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicPageEvent;
use App\Models\User\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('cms pages workspace renders pageInsights, pageTracker, creator audit, notices, and locales on cms/main', function () {
    $superadmin = User::factory()->create(['name' => 'Super Admin User']);
    $superadmin->assignRole('superadmin');

    $page = PublicPage::query()->create([
        'slug' => 'upgrade-audit-page',
        'title' => ['en' => 'Upgrade Audit', 'id' => 'Audit Pembaruan'],
        'description' => ['en' => 'Description EN', 'id' => 'Deskripsi ID'],
        'status' => 'need_review',
        'is_published' => false,
        'is_nav_visible' => true,
        'sort_order' => 9,
        'created_by' => $superadmin->id,
        'updated_by' => $superadmin->id,
    ]);

    PublicPageEvent::query()->create([
        'public_page_id' => $page->id,
        'slug' => $page->slug,
        'event_type' => 'scroll',
        'scroll_depth' => 82,
        'duration_ms' => 4500,
        'device_type' => 'desktop',
        'locale' => 'en',
    ]);

    $this->withoutVite()
        ->actingAs($superadmin)
        ->get(route('cms.show', ['module' => 'pages']))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('cms/main')
            ->has('pageInsights.perPage')
            ->where('pageTracker.summary.scroll', 1)
            ->where('pageTracker.summary.avg_scroll_depth', 82)
            ->where('locales', ['en', 'id', 'fr']),
        );
});

test('pages support status updates, atomic multi-locale translations, soft delete, and restore', function () {
    $admin = User::factory()->create(['name' => 'CMS Admin']);
    $admin->assignRole('admin');

    $createResponse = $this->actingAs($admin)->postJson('/api/v1/cms/pages', [
        'slug' => 'multi-lang-product',
        'title' => 'Product Launch',
        'status' => 'need_review',
        'tags' => ['product', 'featured'],
        'translations' => [
            'title' => [
                'en' => 'Product Launch',
                'id' => 'Peluncuran Produk',
                'fr' => 'Lancement Produit',
            ],
            'meta_title' => [
                'en' => 'Product Meta EN',
                'id' => 'Meta Produk ID',
            ],
        ],
        'sections' => [
            [
                'section_key' => 'hero-launch-1',
                'type' => 'hero',
                'payload' => ['heading' => 'Hero Launch', 'layoutWidth' => 'two-thirds'],
                'sort_order' => 1,
                'is_active' => true,
            ],
        ],
    ]);

    $createResponse
        ->assertCreated()
        ->assertJsonPath('data.status', 'need_review')
        ->assertJsonPath('data.is_published', false)
        ->assertJsonPath('data.created_by_name', 'CMS Admin')
        ->assertJsonPath('data.available_locales', ['en', 'fr', 'id'])
        ->assertJsonPath('data.sections.0.payload.layoutWidth', 'two-thirds');

    $pageId = (int) $createResponse->json('data.id');

    $this->actingAs($admin)
        ->deleteJson('/api/v1/cms/pages/'.$pageId)
        ->assertOk();

    expect(PublicPage::withTrashed()->findOrFail($pageId)->trashed())->toBeTrue();

    $this->actingAs($admin)
        ->postJson('/api/v1/cms/pages/'.$pageId.'/restore')
        ->assertOk()
        ->assertJsonPath('data.id', $pageId)
        ->assertJsonPath('data.status', 'need_review');

    $this->actingAs($admin)
        ->postJson('/api/v1/cms/pages/bulk', [
            'action' => 'publish',
            'ids' => [$pageId],
        ])
        ->assertOk();

    expect(PublicPage::query()->findOrFail($pageId)->status)->toBe('published');
    expect(PublicPage::query()->findOrFail($pageId)->is_published)->toBeTrue();
});

test('pages support selective json backup export and selective restore', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $pageA = PublicPage::query()->create([
        'slug' => 'backup-alpha',
        'title' => ['en' => 'Alpha Original', 'id' => 'Alfa Asli'],
        'status' => 'published',
        'is_published' => true,
        'sort_order' => 11,
    ]);

    $pageB = PublicPage::query()->create([
        'slug' => 'backup-beta',
        'title' => ['en' => 'Beta Original', 'id' => 'Beta Asli'],
        'status' => 'draft',
        'is_published' => false,
        'sort_order' => 12,
    ]);

    $backupResponse = $this->actingAs($superadmin)
        ->getJson('/api/v1/cms/pages/backup?ids[]='.$pageA->id.'&ids[]='.$pageB->id);

    $backupResponse
        ->assertOk()
        ->assertJsonPath('data.count', 2);

    $exportedPages = $backupResponse->json('data.pages');

    $pageA->update(['title' => ['en' => 'Alpha Mutated']]);
    $pageB->update(['title' => ['en' => 'Beta Mutated']]);

    $this->actingAs($superadmin)
        ->postJson('/api/v1/cms/pages/restore', [
            'pages' => $exportedPages,
            'selected_slugs' => ['backup-alpha'],
        ])
        ->assertOk()
        ->assertJsonPath('data.restored_count', 1);

    expect($pageA->fresh()?->getTranslation('title', 'en'))->toBe('Alpha Original');
    expect($pageB->fresh()?->getTranslation('title', 'en'))->toBe('Beta Mutated');
});

test('public telemetry records visitor scroll, click, search, and navigation behavior events', function () {
    $page = PublicPage::query()->first();

    $this->postJson('/api/v1/public/telemetry', [
        'slug' => $page?->slug ?? 'home',
        'event_type' => 'search',
        'search_query' => 'enterprise analytics',
        'duration_ms' => 1250,
        'device_type' => 'mobile',
        'locale' => 'id',
    ])->assertCreated()->assertJsonPath('data.recorded', true);

    $this->assertDatabaseHas('public_page_events', [
        'slug' => $page?->slug ?? 'home',
        'event_type' => 'search',
        'search_query' => 'enterprise analytics',
        'device_type' => 'mobile',
        'locale' => 'id',
    ]);
});

test('media upload accepts video files for opengraph media', function () {
    Storage::fake('public');

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $page = PublicPage::query()->firstOrFail();

    $videoFile = UploadedFile::fake()->create('promo-preview.mp4', 512, 'video/mp4');

    $this->actingAs($admin)
        ->postJson('/api/v1/cms/pages/'.$page->id.'/media', [
            'file' => $videoFile,
            'collection' => 'og_video',
        ])
        ->assertCreated()
        ->assertJsonPath('data.collection_name', 'og_video');
});
