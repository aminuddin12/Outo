<?php

namespace App\Services;

use App\Http\Resources\BlockedIpResource;
use App\Http\Resources\CmsLayoutConfigResource;
use App\Http\Resources\LocalizationSettingsResource;
use App\Http\Resources\PublicAdSlotResource;
use App\Http\Resources\PublicSettingsResource;
use App\Http\Resources\SecuritySettingsResource;
use App\Models\Cms\CmsLayoutConfig;
use App\Models\Cms\PublicAdSlot;
use App\Models\Cms\PublicPage;
use App\Models\System\ActivityLog;
use App\Models\System\ApiPlatform;
use App\Models\System\BlockedIp;
use App\Models\System\PublicVisitLog;
use App\Services\System\LocalizationService;
use App\Settings\PublicCmsSettings;
use App\Settings\SecuritySettings;
use Illuminate\Http\Request;

class SiteConfigurationService
{
    public function __construct(
        private readonly PublicCmsSettings $publicCmsSettings,
        private readonly SecuritySettings $securitySettings,
        private readonly LocalizationService $localizationService,
    ) {}

    public function forSection(string $section, Request $request): array
    {
        return match ($section) {
            'appearance' => $this->appearanceData($request),
            'language' => $this->languageData($request),
            'security' => $this->securityData($request),
            'api' => $this->apiData(),
            'developer' => $this->developerData(),
            'third-party' => $this->thirdPartyData($request),
            'ads-slot' => $this->adsSlotData($request),
            'cms-layout' => $this->cmsLayoutData($request),
            default => [],
        };
    }

    private function appearanceData(Request $request): array
    {
        $pages = PublicPage::query()
            ->published()
            ->ordered()
            ->get()
            ->map(fn (PublicPage $page): array => [
                'slug' => $page->slug,
                'title' => $page->title,
            ])
            ->values()
            ->all();

        $dynamicData = app(DynamicSettingsService::class)->getModuleData('appearance');

        return [
            'component' => 'cp-settings/main',
            'props' => [
                'module' => 'appearance',
                'category' => $dynamicData['category'],
                'groups' => $dynamicData['groups'],
                'settings' => $dynamicData['settings'],
                'pages' => $pages,
            ],
        ];
    }

    private function languageData(Request $request): array
    {
        return [
            'component' => 'cp-settings/main',
            'props' => [
                'module' => 'language',
                'settings' => LocalizationSettingsResource::make($this->localizationService->settings())->resolve($request),
                'catalog' => $this->localizationService->supportedLocalesCatalog(),
                'availableLocales' => $this->localizationService->availableCatalog(),
            ],
        ];
    }

    private function securityData(Request $request): array
    {
        $blockedIps = BlockedIp::query()
            ->latest()
            ->limit(25)
            ->get();

        return [
            'component' => 'cp-settings/main',
            'props' => [
                'module' => 'security',
                'settings' => SecuritySettingsResource::make($this->securitySettings)->resolve($request),
                'blockedIps' => BlockedIpResource::collection($blockedIps)->resolve($request),
                'stats' => [
                    'blockedCount' => BlockedIp::query()->active()->count(),
                    'blockedHits' => PublicVisitLog::query()->blocked()->count(),
                    'totalVisits' => PublicVisitLog::query()->count(),
                ],
            ],
        ];
    }

    private function apiData(): array
    {
        return [
            'component' => 'cp-settings/main',
            'props' => [
                'module' => 'api',
                'baseUrl' => url('/api/v1'),
                'platformAccess' => [
                    'managementEndpoint' => '/api/v1/system/api-platforms',
                    'contentEndpointTemplate' => '/api/v1/public/pages/{slug}',
                    'contentMethod' => 'GET',
                    'credentialHeaders' => [
                        ['name' => 'X-Public-Key', 'environmentVariable' => 'OUTO_PUBLIC_KEY'],
                        ['name' => 'X-Secret-Key', 'environmentVariable' => 'OUTO_SECRET_KEY'],
                    ],
                    'secretDelivery' => 'shown_once_on_create_and_rotation',
                    'availableScopes' => ApiPlatform::AVAILABLE_SCOPES,
                    'defaultRateLimitPerMinute' => 60,
                    'maximumRateLimitPerMinute' => 1000,
                ],
                'groups' => [
                    [
                        'name' => 'Authentication',
                        'prefix' => '/api/v1/auth',
                        'endpoints' => [
                            ['method' => 'POST', 'path' => '/api/v1/auth/register', 'description' => 'Register a new user account'],
                            ['method' => 'POST', 'path' => '/api/v1/auth/login', 'description' => 'Authenticate with session guard'],
                            ['method' => 'POST', 'path' => '/api/v1/auth/logout', 'description' => 'Terminate current session'],
                        ],
                    ],
                    [
                        'name' => 'User & Preferences',
                        'prefix' => '/api/v1/user',
                        'endpoints' => [
                            ['method' => 'GET', 'path' => '/api/v1/user/profile', 'description' => 'Read authenticated user profile'],
                            ['method' => 'PATCH', 'path' => '/api/v1/user/localization', 'description' => 'Update user preferred language'],
                            ['method' => 'GET', 'path' => '/api/v1/user/roles', 'description' => 'List Spatie roles and permissions'],
                        ],
                    ],
                    [
                        'name' => 'Public CMS',
                        'prefix' => '/api/v1/cms',
                        'endpoints' => [
                            ['method' => 'GET', 'path' => '/api/v1/cms/pages', 'description' => 'QueryBuilder filtered public pages'],
                            ['method' => 'PUT', 'path' => '/api/v1/cms/pages/{publicPage}/translations/{locale}', 'description' => 'Update page and section translations'],
                            ['method' => 'GET', 'path' => '/api/v1/cms/ad-slots', 'description' => 'Manage sponsored ad placements'],
                        ],
                    ],
                    [
                        'name' => 'System & Security',
                        'prefix' => '/api/v1/system',
                        'endpoints' => [
                            ['method' => 'GET', 'path' => '/api/v1/system/public-settings', 'description' => 'Read public CMS & SEO defaults'],
                            ['method' => 'GET', 'path' => '/api/v1/system/localization', 'description' => 'Configure multi-language flags & auto-detection'],
                            ['method' => 'GET', 'path' => '/api/v1/system/security/settings', 'description' => 'Configure anti-bot & anti-DDoS thresholds'],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function developerData(): array
    {
        return [
            'component' => 'cp-settings/main',
            'props' => [
                'module' => 'developer',
                'diagnostics' => [
                    'environment' => app()->environment(),
                    'phpVersion' => PHP_VERSION,
                    'laravelVersion' => app()->version(),
                    'debugbarEnabled' => (bool) config('debugbar.enabled', false),
                    'telescopeEnabled' => (bool) config('telescope.enabled', false),
                    'telescopePath' => '/'.ltrim((string) config('telescope.path', 'telescope'), '/'),
                    'sitemapUrl' => url('/sitemap.xml'),
                    'activityLogsCount' => ActivityLog::query()->count(),
                ],
            ],
        ];
    }

    private function thirdPartyData(Request $request): array
    {
        return [
            'component' => 'cp-settings/main',
            'props' => [
                'module' => 'third-party',
                'settings' => PublicSettingsResource::make($this->publicCmsSettings)->resolve($request),
            ],
        ];
    }

    private function adsSlotData(Request $request): array
    {
        $slots = PublicAdSlot::query()->prioritized()->get();

        return [
            'component' => 'cp-settings/main',
            'props' => [
                'module' => 'ads-slot',
                'adSlotsEnabled' => $this->publicCmsSettings->ad_slots_enabled,
                'slots' => PublicAdSlotResource::collection($slots)->resolve($request),
            ],
        ];
    }

    private function cmsLayoutData(Request $request): array
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasRole('superadmin') || $user->can('cms.layout.manage')), 403);

        $configs = CmsLayoutConfig::query()->orderBy('id')->get();

        return [
            'component' => 'cp-settings/main',
            'props' => [
                'module' => 'cms-layout',
                'configs' => CmsLayoutConfigResource::collection($configs)->resolve($request),
            ],
        ];
    }
}
