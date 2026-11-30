<?php

namespace App\Services\System;

use App\Events\PublicSettingsUpdated;
use App\Models\User\User;
use App\Settings\LocalizationSettings;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LaravelLang\Locales\Data\LocaleData;
use LaravelLang\Locales\Facades\Locales;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Spatie\Translatable\Translatable;

class LocalizationService
{
    private ?LocalizationSettings $cachedSettings = null;

    public function settings(): LocalizationSettings
    {
        if ($this->cachedSettings instanceof LocalizationSettings) {
            return $this->cachedSettings;
        }

        if (Schema::hasTable('settings')) {
            try {
                $this->cachedSettings = app(LocalizationSettings::class);

                return $this->cachedSettings;
            } catch (\Throwable) {
            }
        }

        $fallback = new LocalizationSettings;
        $fallback->default_locale = 'en';
        $fallback->fallback_locale = 'en';
        $fallback->supported_locales = ['en', 'id', 'fr'];
        $fallback->ui_localization_enabled = true;
        $fallback->content_localization_enabled = true;
        $fallback->localized_routes_enabled = true;
        $fallback->hide_default_locale_in_url = true;
        $fallback->auto_detect_locale = true;
        $fallback->auto_redirect_localized_route = false;
        $fallback->country_locale_map = [
            'US' => 'en',
            'GB' => 'en',
            'AU' => 'en',
            'NZ' => 'en',
            'SG' => 'en',
            'ID' => 'id',
            'FR' => 'fr',
            'MC' => 'fr',
            'BE' => 'fr',
            'LU' => 'fr',
            'SN' => 'fr',
            'CI' => 'fr',
        ];

        $this->cachedSettings = $fallback;

        return $this->cachedSettings;
    }

    public function updateSettings(array $validated, ?int $userId = null): LocalizationSettings
    {
        $settings = $this->settings();
        $settings->fill($validated);
        $settings->save();
        $this->cachedSettings = $settings;

        $this->syncRuntime();

        PublicSettingsUpdated::dispatch('localization', $userId, $validated);

        return $settings;
    }

    public function syncRuntime(): void
    {
        $settings = $this->settings();
        $supportedCodes = $this->normalizedSupportedCodes($settings);
        $supportedMap = $this->buildSupportedLocalesMap($supportedCodes);

        config()->set('app.fallback_locale', $settings->fallback_locale);
        config()->set('laravellocalization.supportedLocales', $supportedMap);
        config()->set('laravellocalization.hideDefaultLocaleInURL', $settings->hide_default_locale_in_url);
        config()->set('laravellocalization.useAcceptLanguageHeader', $settings->auto_detect_locale);

        LaravelLocalization::setSupportedLocales($supportedMap);
        app(Translatable::class)->fallback(fallbackLocale: $settings->fallback_locale, fallbackAny: true);
    }

    public function resolveForRequest(Request $request, ?string $routeLocale = null): array
    {
        $this->syncRuntime();
        $settings = $this->settings();
        $supported = $this->normalizedSupportedCodes($settings);

        if ($routeLocale !== null && (! $settings->localized_routes_enabled || ! in_array($routeLocale, $supported, true))) {
            abort(404);
        }

        $detectedLocale = $this->detectLocale($request, $routeLocale, $settings, $supported);

        $uiLocale = $settings->ui_localization_enabled ? $detectedLocale : $settings->default_locale;
        $contentLocale = $settings->content_localization_enabled ? $detectedLocale : $settings->default_locale;

        if (in_array($uiLocale, $supported, true)) {
            LaravelLocalization::setLocale($uiLocale);
        }

        App::setLocale($uiLocale);
        App::setFallbackLocale($settings->fallback_locale);
        Carbon::setLocale($uiLocale);
        Date::setLocale($uiLocale);

        $redirectUrl = $this->resolveAutoRedirectUrl($request, $routeLocale, $detectedLocale, $settings);

        $context = [
            'detectedLocale' => $detectedLocale,
            'uiLocale' => $uiLocale,
            'contentLocale' => $contentLocale,
            'defaultLocale' => $settings->default_locale,
            'fallbackLocale' => $settings->fallback_locale,
            'supportedLocales' => $supported,
            'redirectUrl' => $redirectUrl,
        ];

        $request->attributes->set('localization_context', $context);

        return $context;
    }

    public function activeContentLocale(Request $request): string
    {
        $context = $request->attributes->get('localization_context');

        if (is_array($context) && isset($context['contentLocale']) && is_string($context['contentLocale'])) {
            return $context['contentLocale'];
        }

        $settings = $this->settings();

        return $settings->content_localization_enabled
            ? app()->getLocale()
            : $settings->default_locale;
    }

    public function sharedPayload(Request $request): array
    {
        $settings = $this->settings();
        $context = $request->attributes->get('localization_context');
        $uiLocale = is_array($context) ? ($context['uiLocale'] ?? app()->getLocale()) : app()->getLocale();
        $contentLocale = is_array($context) ? ($context['contentLocale'] ?? app()->getLocale()) : app()->getLocale();
        $supported = $this->supportedLocalesCatalog();

        $availableUrls = [];
        if ($settings->localized_routes_enabled) {
            foreach ($supported as $localeInfo) {
                $code = $localeInfo['code'];
                $availableUrls[$code] = $this->localizedPathFor($request, $code, $settings);
            }
        }

        return [
            'currentLocale' => $uiLocale,
            'contentLocale' => $contentLocale,
            'defaultLocale' => $settings->default_locale,
            'fallbackLocale' => $settings->fallback_locale,
            'supportedLocales' => $supported,
            'uiLocalizationEnabled' => $settings->ui_localization_enabled,
            'contentLocalizationEnabled' => $settings->content_localization_enabled,
            'localizedRoutesEnabled' => $settings->localized_routes_enabled,
            'autoDetectLocale' => $settings->auto_detect_locale,
            'availableUrls' => $availableUrls,
            'messages' => $this->uiMessages($uiLocale, $settings->fallback_locale),
        ];
    }

    public function uiMessages(string $locale, ?string $fallbackLocale = null): array
    {
        $messages = $this->readLocaleFiles($locale);

        if (is_string($fallbackLocale) && $fallbackLocale !== '' && $fallbackLocale !== $locale) {
            $messages += $this->readLocaleFiles($fallbackLocale);
        }

        if ($locale !== 'en' && $fallbackLocale !== 'en') {
            $messages += $this->readLocaleFiles('en');
        }

        return $messages;
    }

    private function readLocaleFiles(string $code): array
    {
        $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '', $code) ?? '';
        if ($sanitized === '') {
            return [];
        }

        $messages = [];
        $jsonPath = lang_path($sanitized.'.json');

        if (is_file($jsonPath)) {
            $decoded = json_decode((string) file_get_contents($jsonPath), true);

            if (is_array($decoded)) {
                foreach ($decoded as $key => $value) {
                    if (is_string($key) && is_string($value)) {
                        $messages[$key] = $value;
                    }
                }
            }
        }

        $uiPath = lang_path($sanitized.'/ui.php');

        if (is_file($uiPath)) {
            $uiEntries = require $uiPath;

            if (is_array($uiEntries)) {
                foreach ($uiEntries as $key => $value) {
                    if (is_string($key) && is_string($value)) {
                        $messages[$key] = $value;
                    }
                }
            }
        }

        return $messages;
    }

    public function supportedLocaleCodes(): array
    {
        return $this->normalizedSupportedCodes($this->settings());
    }

    public function supportedLocalesCatalog(): array
    {
        $settings = $this->settings();
        $codes = $this->normalizedSupportedCodes($settings);

        return array_values(array_map(function (string $code) use ($settings): array {
            $meta = $this->localeMetadata($code);

            return [
                'code' => $code,
                'name' => $meta['name'],
                'native' => $meta['native'],
                'regional' => $meta['regional'],
                'isDefault' => $code === $settings->default_locale,
                'isFallback' => $code === $settings->fallback_locale,
                'installed' => Locales::isInstalled($code),
            ];
        }, $codes));
    }

    public function availableCatalog(): array
    {
        return Locales::available()
            ->map(fn (LocaleData $data): array => [
                'code' => $data->code,
                'name' => $data->localized ?? $data->code,
                'native' => $data->native ?? $data->code,
                'installed' => Locales::isInstalled($data->code),
            ])
            ->values()
            ->all();
    }

    public function syncLanguagePacks(array $locales): array
    {
        $validLocales = array_values(array_filter(
            $locales,
            fn (string $locale): bool => Locales::isAvailable($locale),
        ));

        if ($validLocales === []) {
            return [];
        }

        Artisan::call('lang:add', [
            'locales' => $validLocales,
            '--no-interaction' => true,
        ]);

        return $validLocales;
    }

    public function localizedPathFor(Request $request, string $locale, ?LocalizationSettings $settings = null): string
    {
        $settings ??= $this->settings();
        $supported = $this->normalizedSupportedCodes($settings);
        $segments = $request->segments();

        if (isset($segments[0]) && in_array($segments[0], $supported, true)) {
            array_shift($segments);
        }

        $cleanPath = implode('/', $segments);

        if ($locale === $settings->default_locale && $settings->hide_default_locale_in_url) {
            return $cleanPath === '' ? url('/') : url('/'.$cleanPath);
        }

        return $cleanPath === '' ? url('/'.$locale) : url('/'.$locale.'/'.$cleanPath);
    }

    private function detectLocale(
        Request $request,
        ?string $routeLocale,
        LocalizationSettings $settings,
        array $supported,
    ): string {
        if ($routeLocale !== null && in_array($routeLocale, $supported, true)) {
            if ($request->hasSession()) {
                $request->session()->put('locale', $routeLocale);
            }

            return $routeLocale;
        }

        $queryLocale = $request->query('lang') ?? $request->query('locale');
        if (is_string($queryLocale) && in_array($queryLocale, $supported, true)) {
            if ($request->hasSession()) {
                $request->session()->put('locale', $queryLocale);
            }

            return $queryLocale;
        }

        $user = $request->user();
        if ($user instanceof User && is_string($user->locale) && in_array($user->locale, $supported, true)) {
            return $user->locale;
        }

        if ($request->hasSession()) {
            $sessionLocale = $request->session()->get('locale');
            if (is_string($sessionLocale) && in_array($sessionLocale, $supported, true)) {
                return $sessionLocale;
            }
        }

        if ($settings->auto_detect_locale) {
            $detectedFromBrowser = $this->detectFromAcceptLanguage($request, $supported, true);
            if ($detectedFromBrowser !== null) {
                return $detectedFromBrowser;
            }

            $detectedFromCountry = $this->detectFromCountryHeader($request, $settings, $supported);
            if ($detectedFromCountry !== null) {
                return $detectedFromCountry;
            }
        }

        return in_array($settings->default_locale, $supported, true)
            ? $settings->default_locale
            : 'en';
    }

    private function detectFromAcceptLanguage(
        Request $request,
        array $supported,
        bool $allowAvailableDeviceLocale = false,
    ): ?string {
        $rawHeader = trim((string) $request->header('Accept-Language', ''));

        if ($rawHeader === '' || $rawHeader === '*') {
            return null;
        }

        $languages = $request->getLanguages();
        $firstLanguage = $languages[0] ?? null;

        if (is_string($firstLanguage) && $firstLanguage !== '') {
            if (in_array($firstLanguage, $supported, true)) {
                return $firstLanguage;
            }

            $primaryBase = Str::lower(Str::before(str_replace('-', '_', $firstLanguage), '_'));

            if ($primaryBase !== '' && in_array($primaryBase, $supported, true)) {
                return $primaryBase;
            }

            if ($allowAvailableDeviceLocale && $primaryBase !== '' && Locales::isAvailable($primaryBase)) {
                return $primaryBase;
            }
        }

        foreach ($languages as $language) {
            if (in_array($language, $supported, true)) {
                return $language;
            }

            $baseLanguage = Str::lower(Str::before(str_replace('-', '_', $language), '_'));

            if ($baseLanguage !== '' && in_array($baseLanguage, $supported, true)) {
                return $baseLanguage;
            }
        }

        return null;
    }

    private function detectFromCountryHeader(
        Request $request,
        LocalizationSettings $settings,
        array $supported,
    ): ?string {
        $countryHeaders = ['CF-IPCountry', 'CloudFront-Viewer-Country', 'X-Country-Code', 'X-Visitor-Country'];

        foreach ($countryHeaders as $header) {
            $country = strtoupper(trim((string) $request->header($header, '')));
            if ($country === '' || $country === 'XX') {
                continue;
            }

            $mappedLocale = $settings->country_locale_map[$country] ?? null;

            if (is_string($mappedLocale) && in_array($mappedLocale, $supported, true)) {
                return $mappedLocale;
            }
        }

        return null;
    }

    private function resolveAutoRedirectUrl(
        Request $request,
        ?string $routeLocale,
        string $detectedLocale,
        LocalizationSettings $settings,
    ): ?string {
        if (
            $routeLocale !== null
            || ! $settings->localized_routes_enabled
            || ! $settings->auto_redirect_localized_route
            || ! $request->isMethod('GET')
            || $request->expectsJson()
            || $request->is('api/*', 'cms*', 'main*', 'dashboard*', 'settings*', 'cp-settings*', 'login*', 'register*', 'sitemap.xml', 'ads/*', 'up')
        ) {
            return null;
        }

        if ($detectedLocale === $settings->default_locale && $settings->hide_default_locale_in_url) {
            return null;
        }

        $targetUrl = $this->localizedPathFor($request, $detectedLocale, $settings);

        return $targetUrl !== $request->fullUrl() ? $targetUrl : null;
    }

    private function normalizedSupportedCodes(LocalizationSettings $settings): array
    {
        $codes = array_values(array_unique(array_filter(
            array_map(static fn (mixed $code): string => trim((string) $code), $settings->supported_locales),
            static fn (string $code): bool => $code !== '',
        )));

        if (! in_array($settings->default_locale, $codes, true)) {
            array_unshift($codes, $settings->default_locale);
        }

        return $codes;
    }

    private function buildSupportedLocalesMap(array $codes): array
    {
        $map = [];

        foreach ($codes as $code) {
            $map[$code] = $this->localeMetadata($code);
        }

        return $map;
    }

    private function localeMetadata(string $code): array
    {
        $configured = config('laravellocalization.supportedLocales.'.$code);

        if (is_array($configured)) {
            return [
                'name' => $configured['name'] ?? $code,
                'script' => $configured['script'] ?? 'Latn',
                'native' => $configured['native'] ?? $code,
                'regional' => $configured['regional'] ?? $code,
            ];
        }

        if (Locales::isAvailable($code)) {
            $info = Locales::info($code);

            return [
                'name' => $info->localized ?? $code,
                'script' => 'Latn',
                'native' => $info->native ?? $code,
                'regional' => $code,
            ];
        }

        return [
            'name' => strtoupper($code),
            'script' => 'Latn',
            'native' => strtoupper($code),
            'regional' => $code,
        ];
    }
}
