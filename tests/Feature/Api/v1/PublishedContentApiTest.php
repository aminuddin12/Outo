<?php

use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicSection;
use App\Models\System\ApiAccessLog;
use App\Models\System\ApiPlatform;
use Illuminate\Support\Facades\Hash;

function makePublishedContentPlatform(array $overrides = []): ApiPlatform
{
    return ApiPlatform::query()->create(array_merge([
        'identifier' => 'content-reader',
        'name' => 'Content Reader',
        'public_key' => 'pk_live_test_content_reader',
        'secret_hash' => Hash::make('sk_live_test_content_reader_secret'),
        'scopes' => [ApiPlatform::CONTENT_READ_SCOPE],
        'rate_limit_per_minute' => 60,
    ], $overrides));
}

function makePublishedContentPage(string $slug, string $status = 'published', bool $published = true): PublicPage
{
    $page = PublicPage::query()->create([
        'slug' => $slug,
        'title' => 'English title',
        'description' => 'English description',
        'meta_title' => 'English SEO title',
        'meta_description' => 'English SEO description',
        'status' => $status,
        'is_published' => $published,
        'is_nav_visible' => true,
        'sort_order' => 1,
        'published_at' => now()->subMinute(),
    ]);

    $page->setTranslation('title', 'id', 'Judul Indonesia');
    $page->setTranslation('description', 'id', 'Deskripsi Indonesia');
    $page->setTranslation('meta_title', 'id', 'Judul SEO Indonesia');
    $page->setTranslation('meta_description', 'id', 'Deskripsi SEO Indonesia');
    $page->save();

    PublicSection::query()->create([
        'public_page_id' => $page->id,
        'section_key' => 'hero-main',
        'type' => 'hero',
        'payload' => [
            'heading' => 'English section heading',
            'subheading' => 'English section body',
        ],
        'translations' => [
            'id' => [
                'heading' => 'Judul section',
                'subheading' => 'Isi section',
            ],
        ],
        'sort_order' => 1,
        'is_active' => true,
    ]);

    return $page;
}

test('public content requires both platform keys', function () {
    makePublishedContentPlatform();
    makePublishedContentPage('api-public-news');

    $this->getJson('/api/v1/public/pages/api-public-news', [
        'X-Public-Key' => 'pk_live_test_content_reader',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('message', __('api_platform.errors.credentials_required'));

    $this->getJson('/api/v1/public/pages/api-public-news', [
        'X-Secret-Key' => 'sk_live_test_content_reader_secret',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('message', __('api_platform.errors.credentials_required'));
});

test('public content returns published fields in the resolved locale and records platform access', function () {
    $platform = makePublishedContentPlatform();
    makePublishedContentPage('api-localized-news');

    $response = $this->getJson('/api/v1/public/pages/api-localized-news?locale=id', [
        'X-Public-Key' => $platform->public_key,
        'X-Secret-Key' => 'sk_live_test_content_reader_secret',
    ]);

    $response->assertOk()
        ->assertHeader('Content-Language', 'id')
        ->assertHeader('Vary', 'Accept-Language')
        ->assertHeader('Cache-Control', 'max-age=60, private')
        ->assertJsonPath('data.schema_version', 1)
        ->assertJsonPath('data.page.slug', 'api-localized-news')
        ->assertJsonPath('data.page.locale', 'id')
        ->assertJsonPath('data.page.title', 'Judul Indonesia')
        ->assertJsonPath('data.sections.0.key', 'hero-main')
        ->assertJsonPath('data.sections.0.payload.heading', 'Judul section')
        ->assertJsonMissingPath('data.page.status')
        ->assertJsonMissingPath('data.page.tracking_config');

    $accessLog = ApiAccessLog::query()->latest('id')->firstOrFail();

    expect($accessLog->scope)->toBe('platform_content')
        ->and($accessLog->api_platform_id)->toBe($platform->id)
        ->and($accessLog->ip_address)->toBeNull();
});

test('public content rejects invalid or revoked platform keys and hides draft pages', function () {
    $platform = makePublishedContentPlatform();
    $expiredPlatform = makePublishedContentPlatform([
        'identifier' => 'expired-content-reader',
        'public_key' => 'pk_live_test_expired_reader',
        'expires_at' => now()->subMinute(),
    ]);
    $draft = makePublishedContentPage('api-hidden-draft', 'draft', false);

    $this->getJson('/api/v1/public/pages/'.$draft->slug, [
        'X-Public-Key' => $platform->public_key,
        'X-Secret-Key' => 'sk_live_wrong_secret',
    ])->assertUnauthorized();

    $this->getJson('/api/v1/public/pages/'.$draft->slug, [
        'X-Public-Key' => $expiredPlatform->public_key,
        'X-Secret-Key' => 'sk_live_test_content_reader_secret',
    ])->assertUnauthorized();

    $this->getJson('/api/v1/public/pages/'.$draft->slug, [
        'X-Public-Key' => $platform->public_key,
        'X-Secret-Key' => 'sk_live_test_content_reader_secret',
    ])->assertNotFound();

    $platform->forceFill(['revoked_at' => now()])->save();

    $this->getJson('/api/v1/public/pages/api-hidden-draft', [
        'X-Public-Key' => $platform->public_key,
        'X-Secret-Key' => 'sk_live_test_content_reader_secret',
    ])->assertUnauthorized();
});

test('public content enforces scope and platform request limits', function () {
    $platform = makePublishedContentPlatform([
        'identifier' => 'limited-content-reader',
        'public_key' => 'pk_live_test_limited_reader',
        'scopes' => [],
        'rate_limit_per_minute' => 2,
    ]);
    makePublishedContentPage('api-limited-news');

    $headers = [
        'X-Public-Key' => $platform->public_key,
        'X-Secret-Key' => 'sk_live_test_content_reader_secret',
    ];

    $this->getJson('/api/v1/public/pages/api-limited-news', $headers)
        ->assertForbidden()
        ->assertJsonPath('message', __('api_platform.errors.scope_denied'));

    $platform->forceFill(['scopes' => [ApiPlatform::CONTENT_READ_SCOPE]])->save();

    $this->getJson('/api/v1/public/pages/api-limited-news', $headers)->assertOk();
    $this->getJson('/api/v1/public/pages/api-limited-news', $headers)->assertTooManyRequests();
});
