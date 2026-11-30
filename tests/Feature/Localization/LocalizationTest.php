<?php

use App\Models\Cms\PublicAdSlot;
use App\Models\Cms\PublicPage;
use App\Models\User\User;
use Inertia\Testing\AssertableInertia as Assert;

test('default system locale is english and serves english ui and content', function () {
    $this
        ->withoutVite()
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/main')
            ->where('localization.currentLocale', 'en')
            ->where('localization.defaultLocale', 'en')
            ->where('page.locale', 'en')
            ->where('page.title', 'Outo — Modern Digital Platform'),
        );
});

test('automatically detects french visitor via accept-language and serves french ui and content', function () {
    $this
        ->withoutVite()
        ->withHeaders(['Accept-Language' => 'fr-FR,fr;q=0.9,en;q=0.5'])
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/main')
            ->where('localization.currentLocale', 'fr')
            ->where('page.locale', 'fr')
            ->where('page.title', 'Outo — Plateforme Numérique Moderne'),
        );

    expect(app()->getLocale())->toBe('fr');
    expect(__('auth.failed'))->toContain('identifiants');
});

test('automatically detects french visitor via geo country header when accept-language is absent', function () {
    $this
        ->withoutVite()
        ->withHeaders([
            'Accept-Language' => '',
            'CF-IPCountry' => 'FR',
        ])
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/main')
            ->where('localization.currentLocale', 'fr')
            ->where('page.locale', 'fr'),
        );
});

test('user can configure personal preferred language via profile api and overrides system default', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patchJson('/api/v1/user/localization', [
            'locale' => 'id',
        ])
        ->assertOk()
        ->assertJsonPath('data.locale', 'id');

    $this->actingAs($user)
        ->withoutVite()
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('localization.currentLocale', 'id')
            ->where('page.title', 'Outo — Platform Digital Modern'),
        );

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'locale' => 'fr',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->locale)->toBe('fr');
});

test('admin can configure ui content localized routes and auto detect toggles in system settings', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    $this->actingAs($viewer)
        ->getJson('/api/v1/system/localization')
        ->assertForbidden();

    $this->actingAs($admin)
        ->getJson('/api/v1/system/localization/available')
        ->assertOk()
        ->assertJsonStructure(['data' => [['code', 'name', 'native', 'installed']]]);

    $this->actingAs($admin)
        ->patchJson('/api/v1/system/localization', [
            'default_locale' => 'en',
            'ui_localization_enabled' => false,
            'content_localization_enabled' => true,
            'localized_routes_enabled' => true,
            'auto_detect_locale' => true,
            'auto_redirect_localized_route' => false,
        ])
        ->assertOk()
        ->assertJsonPath('data.ui_localization_enabled', false);

    $this
        ->withoutVite()
        ->withHeaders(['Accept-Language' => 'fr-FR,fr;q=0.9'])
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('localization.currentLocale', 'en')
            ->where('localization.contentLocale', 'fr')
            ->where('page.locale', 'fr'),
        );
});

test('localized routes resolve prefixed urls and respect localized_routes_enabled toggle', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this
        ->withoutVite()
        ->get('/fr/promo')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('page.slug', 'promo')
            ->where('page.locale', 'fr')
            ->where('page.title', 'Promotions & Offres Saisonnières'),
        );

    $this->actingAs($admin)
        ->patchJson('/api/v1/system/localization', [
            'localized_routes_enabled' => false,
        ])
        ->assertOk();

    $this->get('/fr/promo')->assertNotFound();
});

test('auto redirect localized route redirects french visitor to localized prefix when enabled', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->patchJson('/api/v1/system/localization', [
            'localized_routes_enabled' => true,
            'auto_detect_locale' => true,
            'auto_redirect_localized_route' => true,
        ])
        ->assertOk();

    $this
        ->withHeaders(['Accept-Language' => 'fr-FR,fr;q=0.9'])
        ->get('/promo')
        ->assertRedirect('/fr/promo');
});

test('cms page section and ad slot translations update via api v1 and render in localized routes', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $promoPage = PublicPage::query()->bySlug('promo')->firstOrFail();
    $adSlot = PublicAdSlot::query()->firstOrFail();

    $this->actingAs($admin)
        ->putJson('/api/v1/cms/pages/'.$promoPage->id.'/translations/fr', [
            'title' => 'Campagne Spéciale France',
            'meta_title' => 'Campagne Spéciale France SEO',
            'sections' => [
                'promo-hero' => [
                    'heading' => 'Lancez votre CMS public en français',
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('data.translations.title.fr', 'Campagne Spéciale France');

    $this->actingAs($admin)
        ->putJson('/api/v1/cms/ad-slots/'.$adSlot->id.'/translations/fr', [
            'badge' => 'Sponsorisé',
            'title' => 'Automatisez votre publication avec Outo Cloud',
            'cta_label' => 'Voir l\'offre',
        ])
        ->assertOk()
        ->assertJsonPath('data.translations.title.fr', 'Automatisez votre publication avec Outo Cloud');

    $this
        ->withoutVite()
        ->get('/fr/promo')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('page.title', 'Campagne Spéciale France')
            ->where('page.sections.0.heading', 'Lancez votre CMS public en français')
            ->where('page.adSlots.0.title', 'Automatisez votre publication avec Outo Cloud')
            ->where('page.adSlots.0.badge', 'Sponsorisé'),
        );
});

test('authenticated pages share user preferred locale across cms main settings and cp settings', function () {
    $superadmin = User::factory()->create(['locale' => 'id']);
    $superadmin->assignRole('superadmin');

    foreach ([
        route('cms.show', 'pages'),
        route('main.show', 'pages'),
        route('cp-settings.show', 'language'),
        route('profile.edit'),
    ] as $url) {
        $this->actingAs($superadmin)
            ->withoutVite()
            ->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('localization.currentLocale', 'id')
                ->where('localization.uiLocalizationEnabled', true)
                ->where('localization.messages.Dashboard', 'Dasbor')
                ->where('localization.messages.Site Configuration', 'Konfigurasi Situs'),
            );
    }

    $superadmin->forceFill(['locale' => 'fr'])->save();

    $this->actingAs($superadmin)
        ->withoutVite()
        ->get(route('cms.show', 'pages'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('localization.currentLocale', 'fr')
            ->where('localization.messages.Dashboard', 'Tableau de bord')
            ->where('localization.messages.Site Configuration', 'Configuration du site'),
        );

    $this->actingAs($superadmin)
        ->patchJson('/api/v1/system/localization', [
            'ui_localization_enabled' => false,
        ])
        ->assertOk();

    $this->actingAs($superadmin)
        ->withoutVite()
        ->get(route('cp-settings.show', 'language'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('localization.currentLocale', 'en')
            ->where('localization.uiLocalizationEnabled', false)
            ->where('localization.messages.Dashboard', 'Dashboard'),
        );
});

test('english locale messages and browser accept-language are preserved even when fallback locale is id or country header is id', function () {
    $superadmin = User::factory()->create(['locale' => 'id']);
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->patchJson('/api/v1/system/localization', [
            'default_locale' => 'en',
            'fallback_locale' => 'id',
            'supported_locales' => ['en', 'id'],
            'ui_localization_enabled' => true,
            'auto_detect_locale' => true,
        ])
        ->assertOk();

    $this->actingAs($superadmin)
        ->patchJson('/api/v1/user/localization', [
            'locale' => 'en',
        ])
        ->assertOk();

    $this->actingAs($superadmin)
        ->withoutVite()
        ->withHeaders([
            'Accept-Language' => 'en-US,en;q=0.9',
            'CF-IPCountry' => 'ID',
        ])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('localization.currentLocale', 'en')
            ->where('localization.messages.Dashboard', 'Dashboard')
            ->where('localization.messages.Site Configuration', 'Site Configuration'),
        );

    $this->actingAs($superadmin)
        ->patchJson('/api/v1/user/localization', [
            'locale' => null,
        ])
        ->assertOk();

    $this->actingAs($superadmin)
        ->withoutVite()
        ->withHeaders([
            'Accept-Language' => 'en-US,en;q=0.9',
            'CF-IPCountry' => 'ID',
        ])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('localization.currentLocale', 'en')
            ->where('localization.messages.Dashboard', 'Dashboard')
            ->where('localization.messages.Site Configuration', 'Site Configuration'),
        );
});

test('html lang attribute reflects active locale and device default respects indonesian and japanese device languages', function () {
    $superadmin = User::factory()->create(['locale' => 'id']);
    $superadmin->assignRole('superadmin');

    $this->actingAs($superadmin)
        ->patchJson('/api/v1/system/localization', [
            'default_locale' => 'en',
            'fallback_locale' => 'id',
            'supported_locales' => ['en', 'id'],
            'ui_localization_enabled' => true,
            'auto_detect_locale' => true,
        ])
        ->assertOk();

    $idResponse = $this->actingAs($superadmin)
        ->withoutVite()
        ->get(route('dashboard'))
        ->assertOk();

    expect($idResponse->getContent())->toContain('<html lang="id"');

    $this->actingAs($superadmin)
        ->patchJson('/api/v1/user/localization', [
            'locale' => null,
        ])
        ->assertOk();

    $deviceIdResponse = $this->actingAs($superadmin)
        ->withoutVite()
        ->withHeaders([
            'Accept-Language' => 'id-ID,id;q=0.9,en-US;q=0.8',
        ])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('localization.currentLocale', 'id')
            ->where('localization.messages.Dashboard', 'Dasbor'),
        );

    expect($deviceIdResponse->getContent())->toContain('<html lang="id"');

    $deviceJaResponse = $this->actingAs($superadmin)
        ->withoutVite()
        ->withHeaders([
            'Accept-Language' => 'ja-JP,ja;q=0.9,en-US;q=0.8',
        ])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('localization.currentLocale', 'ja')
            ->where('localization.messages.Dashboard', 'ダッシュボード')
            ->where('localization.messages.Site Configuration', 'サイト設定')
            ->where('localization.messages.Security', 'セキュリティ'),
        );

    expect($deviceJaResponse->getContent())->toContain('<html lang="ja"');

    $this->actingAs($superadmin)
        ->patchJson('/api/v1/system/localization', [
            'default_locale' => 'en',
            'fallback_locale' => 'id',
            'supported_locales' => ['en', 'id', 'ja'],
        ])
        ->assertOk();

    $this->actingAs($superadmin)
        ->patchJson('/api/v1/user/localization', [
            'locale' => 'ja',
        ])
        ->assertOk();

    $explicitJaResponse = $this->actingAs($superadmin)
        ->withoutVite()
        ->withHeaders([
            'Accept-Language' => 'en-US,en;q=0.9',
        ])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('localization.currentLocale', 'ja')
            ->where('localization.messages.Dashboard', 'ダッシュボード')
            ->where('localization.messages.Language', '言語'),
        );

    expect($explicitJaResponse->getContent())->toContain('<html lang="ja"');
});
