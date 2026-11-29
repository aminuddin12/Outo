<?php

use App\Jobs\GeneratePublicSitemapJob;
use App\Jobs\RunSystemBackupJob;
use App\Models\Cms\PublicAdSlot;
use App\Models\Cms\PublicPage;
use App\Models\System\BlockedIp;
use App\Models\User\User;
use App\Settings\PublicCmsSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;

test('api v1 auth endpoints register login and logout user', function () {
    $register = $this->postJson('/api/v1/auth/register', [
        'name' => 'Api User',
        'email' => 'apiuser@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $register->assertCreated()->assertJsonPath('data.email', 'apiuser@example.com');

    $this->postJson('/api/v1/auth/logout')->assertOk();

    $this->postJson('/api/v1/auth/login', [
        'email' => 'apiuser@example.com',
        'password' => 'Password123!',
    ])->assertOk()->assertJsonPath('data.email', 'apiuser@example.com');
});

test('api v1 user profile settings and role assignment work with spatie permissions', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $member = User::factory()->create();

    $this->actingAs($admin)
        ->patchJson('/api/v1/user/settings', [
            'company_name' => 'Outo Corp',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
        ])
        ->assertOk()
        ->assertJsonPath('data.company_name', 'Outo Corp');

    $this->actingAs($admin)
        ->putJson('/api/v1/user/'.$member->id.'/roles', [
            'roles' => ['editor'],
        ])
        ->assertOk()
        ->assertJsonPath('data.roles.0', 'editor');

    $this->actingAs($member)
        ->getJson('/api/v1/system/public-settings')
        ->assertForbidden();
});

test('api v1 cms pages support crud query builder filtering tags media upload and excel export', function () {
    Storage::fake('public');

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $createResponse = $this->actingAs($admin)->postJson('/api/v1/cms/pages', [
        'slug' => 'black-friday',
        'title' => 'Black Friday Deals',
        'description' => 'Seasonal landing campaign',
        'meta_title' => 'Black Friday SEO Title',
        'tags' => ['campaign', 'promo'],
        'sections' => [
            [
                'section_key' => 'bf-hero',
                'type' => 'hero',
                'payload' => [
                    'badge' => 'Sale',
                    'heading' => 'Big Savings',
                    'subheading' => 'Limited time offer',
                    'primaryAction' => ['label' => 'Shop Now', 'href' => '/contact'],
                    'media' => [
                        'title' => 'Hero',
                        'caption' => 'Campaign',
                        'badge' => 'Live',
                        'ratio' => 'video',
                        'src' => null,
                        'alt' => 'Campaign preview',
                    ],
                ],
            ],
        ],
    ]);

    $createResponse->assertCreated()
        ->assertJsonPath('data.slug', 'black-friday')
        ->assertJsonPath('data.tags.0', 'campaign');

    $pageId = $createResponse->json('data.id');
    $page = PublicPage::query()->findOrFail($pageId);

    $this->actingAs($admin)
        ->getJson('/api/v1/cms/pages?filter[slug]=black-friday&include=sections,tags')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($admin)
        ->postJson('/api/v1/cms/pages/'.$page->id.'/media', [
            'file' => UploadedFile::fake()->image('banner.png', 1200, 630),
            'collection' => 'og_image',
        ])
        ->assertCreated();

    expect($page->getMedia('og_image'))->toHaveCount(1);

    $exportResponse = $this->actingAs($admin)->get('/api/v1/cms/pages/export');
    $exportResponse->assertOk();
});

test('api v1 cms ad slots and system settings security activity logs backup and sitemap endpoints work', function () {
    Bus::fake([RunSystemBackupJob::class, GeneratePublicSitemapJob::class]);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->postJson('/api/v1/cms/ad-slots', [
            'key' => 'promo-leaderboard',
            'name' => 'Promo Leaderboard',
            'placement' => 'footer_banner',
            'format' => 'leaderboard',
            'page_slug' => 'promo',
            'badge' => 'Sponsor',
            'title' => 'Partner Spotlight',
            'target_url' => '/services',
            'is_active' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('data.key', 'promo-leaderboard');

    expect(PublicAdSlot::query()->where('key', 'promo-leaderboard')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->patchJson('/api/v1/system/public-settings', [
            'default_entry_slug' => 'promo',
            'google_analytics_id' => 'G-OUTO12345',
            'ad_slots_enabled' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.default_entry_slug', 'promo')
        ->assertJsonPath('data.google_analytics_id', 'G-OUTO12345');

    expect(app(PublicCmsSettings::class)->default_entry_slug)->toBe('promo');

    $blockResponse = $this->actingAs($admin)
        ->postJson('/api/v1/system/security/blocked-ips', [
            'ip_address' => '198.51.100.77',
            'reason' => 'Manual abuse block',
        ])
        ->assertCreated();

    $blockedId = $blockResponse->json('data.id');
    expect(BlockedIp::query()->where('ip_address', '198.51.100.77')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->deleteJson('/api/v1/system/security/blocked-ips/'.$blockedId)
        ->assertOk();

    $this->actingAs($admin)
        ->getJson('/api/v1/system/activity-logs')
        ->assertOk()
        ->assertJsonStructure(['data']);

    $this->actingAs($admin)
        ->postJson('/api/v1/system/backups', ['only_db' => true])
        ->assertStatus(202);

    $this->actingAs($admin)
        ->postJson('/api/v1/system/sitemap/regenerate')
        ->assertStatus(202);

    Bus::assertDispatched(RunSystemBackupJob::class);
    Bus::assertDispatched(GeneratePublicSitemapJob::class);
});
