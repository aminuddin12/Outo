<?php

use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicSection;
use App\Models\User\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('only superadmin can view and update cms layout configuration outside cms routes', function () {
    $member = User::factory()->create();
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $superadmin = User::factory()->create();
    $superadmin->assignRole('superadmin');

    $this->actingAs($member)
        ->get(route('cp-settings.show', ['section' => 'cms-layout']))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('cp-settings.show', ['section' => 'cms-layout']))
        ->assertForbidden();

    $this->actingAs($admin)
        ->putJson('/api/v1/system/cms-layout/pages', ['density' => 'compact'])
        ->assertForbidden();

    $this->withoutVite()
        ->actingAs($superadmin)
        ->get(route('cp-settings.show', ['section' => 'cms-layout']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('cp-settings/main')
            ->where('module', 'cms-layout')
            ->has('configs', 7),
        );

    $this->actingAs($superadmin)
        ->putJson('/api/v1/system/cms-layout/pages', [
            'density' => 'compact',
            'surface_variant' => 'muted',
            'public_rhythm' => 'spacious',
        ])
        ->assertOk()
        ->assertJsonPath('data.density', 'compact')
        ->assertJsonPath('data.public_rhythm', 'spacious');

    $this->withoutVite()
        ->actingAs($superadmin)
        ->get(route('cms.show', ['module' => 'pages']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('layoutConfig.density', 'compact')
            ->where('layoutConfig.surface_variant', 'muted'),
        );
});

test('navigation builder presets can be created and bound to public pages', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $createNav = $this->actingAs($admin)->postJson('/api/v1/cms/navigations', [
        'name' => 'Promo Custom Nav',
        'slug' => 'promo-custom-nav',
        'scope' => 'combined',
        'brand_name' => 'Promo Brand',
        'tagline' => 'Limited Campaign Header',
        'nav_items' => [
            ['id' => 'p1', 'title' => 'Deal Highlights', 'href' => '/promo'],
            ['id' => 'p2', 'title' => 'Support', 'href' => '/contact'],
        ],
        'cta_actions' => [
            ['label' => 'Claim Discount', 'href' => '/contact'],
        ],
        'footer_columns' => [
            [
                'id' => 'f1',
                'title' => 'Campaign',
                'links' => [
                    ['title' => 'Promo Rules', 'href' => '/promo'],
                ],
            ],
        ],
        'copyright_text' => 'Custom Campaign Copyright',
        'style_variant' => 'minimal',
        'is_active' => true,
    ]);

    $createNav->assertCreated()->assertJsonPath('data.slug', 'promo-custom-nav');
    $navId = $createNav->json('data.id');

    $promoPage = PublicPage::query()->where('slug', 'promo')->firstOrFail();

    $this->actingAs($admin)
        ->patchJson('/api/v1/cms/pages/'.$promoPage->id, [
            'header_navigation_id' => $navId,
            'footer_navigation_id' => $navId,
        ])
        ->assertOk()
        ->assertJsonPath('data.header_navigation_id', $navId);

    $this->withoutVite()
        ->get('/promo')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/main')
            ->where('site.brandName', 'Promo Brand')
            ->has('site.navItems', 2)
            ->where('site.navItems.0.title', 'Deal Highlights')
            ->where('site.ctaActions.0.label', 'Claim Discount')
            ->where('site.footerColumns.0.title', 'Campaign')
            ->where('site.copyright', 'Custom Campaign Copyright'),
        );
});

test('sections support standalone crud reorder bulk actions and webp media optimization', function () {
    Storage::fake('public');

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $homePage = PublicPage::query()->where('slug', 'home')->firstOrFail();

    $createSection = $this->actingAs($admin)->postJson('/api/v1/cms/sections', [
        'public_page_id' => $homePage->id,
        'section_key' => 'custom-faq-block',
        'type' => 'faq',
        'payload' => [
            'badge' => 'FAQ',
            'heading' => 'Builder Questions',
            'subheading' => 'Answered dynamically',
            'items' => [
                ['question' => 'Can I reorder?', 'answer' => 'Yes via drag and drop.'],
            ],
        ],
        'is_active' => true,
    ]);

    $createSection->assertCreated()->assertJsonPath('data.section_key', 'custom-faq-block');
    $sectionId = $createSection->json('data.id');

    $firstSection = PublicSection::query()->where('public_page_id', $homePage->id)->ordered()->firstOrFail();

    $this->actingAs($admin)
        ->postJson('/api/v1/cms/sections/reorder', [
            'items' => [
                ['id' => $sectionId, 'sort_order' => 1],
                ['id' => $firstSection->id, 'sort_order' => 2],
            ],
        ])
        ->assertOk();

    expect(PublicSection::query()->find($sectionId)?->sort_order)->toBe(1);

    $upload = $this->actingAs($admin)->postJson('/api/v1/cms/media', [
        'public_page_id' => $homePage->id,
        'collection' => 'gallery',
        'name' => 'Optimized Banner',
        'file' => UploadedFile::fake()->image('hero.png', 800, 600),
    ]);

    $upload->assertCreated()
        ->assertJsonStructure([
            'data' => ['id', 'url', 'thumb_url', 'optimized_url'],
        ]);

    $this->actingAs($admin)
        ->postJson('/api/v1/cms/pages/bulk', [
            'action' => 'unpublish',
            'ids' => [$homePage->id],
        ])
        ->assertOk()
        ->assertJsonPath('data.affected', 1);

    expect($homePage->fresh()->is_published)->toBeFalse();

    $this->actingAs($admin)
        ->deleteJson('/api/v1/cms/sections/'.$sectionId)
        ->assertOk();
});
