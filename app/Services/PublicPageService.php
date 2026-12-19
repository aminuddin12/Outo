<?php

namespace App\Services;

use App\Events\PublicPageViewed;
use App\Helpers\IpFingerprintHelper;
use App\Helpers\SlugHelper;
use App\Models\Cms\CmsLayoutConfig;
use App\Models\Cms\CmsNavigation;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicSection;
use App\Models\System\CompanyProfile;
use App\Services\Analitics\VisitorEnrichmentService;
use App\Services\Cms\AdSlotService;
use App\Services\Cms\PublicRenderResolver;
use App\Services\System\LocalizationService;
use App\Settings\PublicCmsSettings;
use App\Support\SeoMetaBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class PublicPageService
{
    public function __construct(
        private readonly PublicCmsSettings $settings,
        private readonly SeoMetaBuilder $seoMetaBuilder,
        private readonly AdSlotService $adSlotService,
        private readonly LocalizationService $localizationService,
        private readonly VisitorEnrichmentService $visitorEnrichmentService,
        private readonly PublicRenderResolver $renderResolver,
    ) {}

    public function resolveDefaultSlug(): string
    {
        return SlugHelper::normalize($this->settings->default_entry_slug);
    }

    public function shouldRedirectDefaultEntry(): bool
    {
        return $this->settings->default_entry_mode === 'redirect'
            && $this->resolveDefaultSlug() !== 'home';
    }

    public function findPage(string $slug, Request $request, ?string $requestedSlug = null): ?array
    {
        $normalizedSlug = SlugHelper::normalize($slug);

        $page = PublicPage::query()
            ->published()
            ->bySlug($normalizedSlug)
            ->with(['activeSections', 'tags', 'media', 'headerNavigation', 'footerNavigation'])
            ->first();

        if (! $page instanceof PublicPage) {
            return null;
        }

        $contentLocale = $this->localizationService->activeContentLocale($request);
        $fallbackLocale = $this->localizationService->settings()->fallback_locale;
        $page->setLocale($contentLocale);

        $site = $this->siteMetadata($request, $page);
        $brandName = $site['brandName'];

        $sections = $page->activeSections->map(fn (PublicSection $section): array => [
            'id' => $section->section_key,
            'type' => $section->type,
            ...$section->resolvePayload($contentLocale, $fallbackLocale),
        ])->values()->all();

        $rhythm = CmsLayoutConfig::query()
            ->where('module_key', 'pages')
            ->value('public_rhythm') ?: 'default';

        $renderResult = $this->renderResolver->resolveForPage($normalizedSlug, $request);

        $resolvedPayload = [
            'slug' => $page->slug,
            'locale' => $contentLocale,
            'title' => $page->getTranslation('title', $contentLocale),
            'description' => $page->getTranslation('description', $contentLocale) ?? '',
            'seo' => $this->seoMetaBuilder->build($page, $request, $brandName, $contentLocale),
            'adSlots' => $this->adSlotService->activeForPage($page->slug, true, $contentLocale),
            'tags' => $page->tags->pluck('name')->values()->all(),
            'rhythm' => $rhythm,
            'sections' => $sections,
            '_site' => $site,
        ];

        if ($renderResult['found'] ?? false) {
            $presentationPayload = Arr::only($renderResult['page'] ?? [], [
                'presentation_revision',
                'content_revision',
                'schema_version',
                'fallback_locale',
                'theme',
                'layout',
                'navigation',
                'content',
                'motion',
                'accessibility',
            ]);
            $resolvedPayload = array_merge($resolvedPayload, $presentationPayload);
        }

        $this->recordPageView($request, $requestedSlug ?? $normalizedSlug, $page->slug);

        return $resolvedPayload;
    }

    public function siteMetadata(Request $request, ?PublicPage $page = null): array
    {
        $user = $request->user();
        $company = $user !== null ? CompanyProfile::forUser($user)->first() : null;
        $defaultBrandName = $company?->company_name ?: ($this->settings->site_name ?: config('app.name', 'Outo'));
        $defaultTagline = $this->settings->site_tagline ?: 'Modular Content & Operations Platform';
        $defaultSlug = $this->resolveDefaultSlug();
        $contentLocale = $this->localizationService->activeContentLocale($request);
        $localizationSettings = $this->localizationService->settings();
        $prefix = ($localizationSettings->localized_routes_enabled && $contentLocale !== $localizationSettings->default_locale)
            ? '/'.$contentLocale
            : '';

        $headerPreset = $page?->headerNavigation;
        $footerPreset = $page?->footerNavigation;

        if ($headerPreset instanceof CmsNavigation && $headerPreset->is_active && is_array($headerPreset->nav_items)) {
            $brandName = $headerPreset->brand_name ?: $defaultBrandName;
            $tagline = $headerPreset->tagline ?: $defaultTagline;
            $navItems = array_map(function (array $item) use ($prefix): array {
                $href = (string) ($item['href'] ?? '/');
                if ($prefix !== '' && str_starts_with($href, '/') && ! str_starts_with($href, $prefix.'/') && $href !== $prefix) {
                    $href = $href === '/' ? $prefix : $prefix.$href;
                }

                return [
                    'title' => (string) ($item['title'] ?? 'Link'),
                    'href' => $href,
                    'description' => (string) ($item['description'] ?? ''),
                    'badge' => $item['badge'] ?? null,
                    'openInNewTab' => (bool) ($item['openInNewTab'] ?? false),
                ];
            }, $headerPreset->nav_items);
            $navItems = array_values(array_filter($navItems, fn (array $item): bool => $this->isPublicNavTargetAllowed($item['href'])));
            $ctaActions = is_array($headerPreset->cta_actions) ? $headerPreset->cta_actions : [];
            $styleVariant = $headerPreset->style_variant ?: 'default';
            $logoUrl = $headerPreset->logo_url;
        } else {
            $brandName = $defaultBrandName;
            $tagline = $defaultTagline;
            $navPages = PublicPage::query()
                ->published()
                ->navVisible()
                ->ordered()
                ->get();

            $navItems = $navPages->map(function (PublicPage $navPage) use ($defaultSlug, $contentLocale, $prefix): array {
                $href = $navPage->slug === $defaultSlug
                    ? ($prefix !== '' ? $prefix : '/')
                    : $prefix.'/'.$navPage->slug;

                $title = $navPage->slug === $defaultSlug && $defaultSlug === 'home' && $contentLocale === 'en'
                    ? 'Home'
                    : $navPage->getTranslation('title', $contentLocale);

                return [
                    'title' => $title,
                    'href' => $href,
                    'description' => $navPage->getTranslation('description', $contentLocale) ?? '',
                ];
            })->values()->all();
            $ctaActions = [];
            $styleVariant = 'default';
            $logoUrl = null;
        }

        $resolvedFooterPreset = $footerPreset instanceof CmsNavigation && $footerPreset->is_active
            ? $footerPreset
            : (($headerPreset instanceof CmsNavigation && $headerPreset->is_active && is_array($headerPreset->footer_columns) && $headerPreset->footer_columns !== [])
                ? $headerPreset
                : null);

        $footerColumns = $resolvedFooterPreset !== null && is_array($resolvedFooterPreset->footer_columns)
            ? $resolvedFooterPreset->footer_columns
            : [
                [
                    'title' => 'Public Pages',
                    'links' => array_slice(array_map(fn (array $item): array => [
                        'title' => $item['title'],
                        'href' => $item['href'],
                    ], $navItems), 0, 3),
                ],
                [
                    'title' => 'Company',
                    'links' => [
                        ['title' => 'About', 'href' => $prefix.'/about'],
                        ['title' => 'Contact', 'href' => $prefix.'/contact'],
                    ],
                ],
                [
                    'title' => 'Workspace',
                    'links' => [
                        ['title' => 'Sign In', 'href' => '/login'],
                        ['title' => 'Create Account', 'href' => '/register'],
                    ],
                ],
            ];

        $copyright = ($resolvedFooterPreset !== null && $resolvedFooterPreset->copyright_text)
            ? $resolvedFooterPreset->copyright_text
            : '© '.date('Y').' '.$brandName.'. All rights reserved.';

        return [
            'brandName' => $brandName,
            'tagline' => $tagline,
            'logoUrl' => $logoUrl,
            'styleVariant' => $styleVariant,
            'ctaActions' => $ctaActions,
            'defaultEntrySlug' => $defaultSlug,
            'locale' => $contentLocale,
            'navItems' => $navItems,
            'footerColumns' => $footerColumns,
            'copyright' => $copyright,
        ];
    }

    private function isPublicNavTargetAllowed(string $href): bool
    {
        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://') || $href === '/' || $href === '') {
            return true;
        }

        $path = parse_url($href, PHP_URL_PATH) ?? $href;
        $path = ltrim($path, '/');

        $segments = explode('/', $path, 2);
        $slug = count($segments) === 2 ? $segments[1] : $segments[0];

        if ($slug === '' || $slug === 'home') {
            return true;
        }

        return PublicPage::query()
            ->published()
            ->bySlug($slug)
            ->exists();
    }

    private function recordPageView(Request $request, string $requestedSlug, string $resolvedSlug): void
    {
        $enrichment = $this->visitorEnrichmentService->fromRequest($request, [
            'locale' => $this->localizationService->activeContentLocale($request),
            'session_id' => $request->hasSession() ? $request->session()->getId() : null,
            'user_id' => $request->user()?->id,
        ]);
        $enrichment['session_id'] = $request->hasSession() ? $request->session()->getId() : null;
        $enrichment['user_id'] = $request->user()?->id;

        PublicPageViewed::dispatch(
            requestedSlug: $requestedSlug,
            resolvedSlug: $resolvedSlug,
            ipAddress: IpFingerprintHelper::resolveIp($request),
            userAgent: IpFingerprintHelper::userAgentSignature($request),
            referer: $request->headers->get('referer'),
            isBot: false,
            riskScore: 0,
            statusCode: 200,
            enrichment: $enrichment,
        );
    }
}
