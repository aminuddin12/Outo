<?php

namespace App\Services;

use App\Events\PublicPageViewed;
use App\Helpers\IpFingerprintHelper;
use App\Helpers\SlugHelper;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicSection;
use App\Models\System\CompanyProfile;
use App\Services\Cms\AdSlotService;
use App\Services\System\LocalizationService;
use App\Settings\PublicCmsSettings;
use App\Support\SeoMetaBuilder;
use Illuminate\Http\Request;

class PublicPageService
{
    public function __construct(
        private readonly PublicCmsSettings $settings,
        private readonly SeoMetaBuilder $seoMetaBuilder,
        private readonly AdSlotService $adSlotService,
        private readonly LocalizationService $localizationService,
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
            ->with(['activeSections', 'tags', 'media'])
            ->first();

        if (! $page instanceof PublicPage) {
            return null;
        }

        $contentLocale = $this->localizationService->activeContentLocale($request);
        $fallbackLocale = $this->localizationService->settings()->fallback_locale;
        $page->setLocale($contentLocale);

        $site = $this->siteMetadata($request);
        $brandName = $site['brandName'];

        $sections = $page->activeSections->map(fn (PublicSection $section): array => [
            'id' => $section->section_key,
            'type' => $section->type,
            ...$section->resolvePayload($contentLocale, $fallbackLocale),
        ])->values()->all();

        $resolvedPayload = [
            'slug' => $page->slug,
            'locale' => $contentLocale,
            'title' => $page->getTranslation('title', $contentLocale),
            'description' => $page->getTranslation('description', $contentLocale) ?? '',
            'seo' => $this->seoMetaBuilder->build($page, $request, $brandName, $contentLocale),
            'adSlots' => $this->adSlotService->activeForPage($page->slug, true, $contentLocale),
            'tags' => $page->tags->pluck('name')->values()->all(),
            'sections' => $sections,
        ];

        $this->recordPageView($request, $requestedSlug ?? $normalizedSlug, $page->slug);

        return $resolvedPayload;
    }

    public function siteMetadata(Request $request): array
    {
        $user = $request->user();
        $company = $user !== null ? CompanyProfile::forUser($user)->first() : null;
        $brandName = $company?->company_name ?: ($this->settings->site_name ?: config('app.name', 'Outo'));
        $defaultSlug = $this->resolveDefaultSlug();
        $contentLocale = $this->localizationService->activeContentLocale($request);
        $localizationSettings = $this->localizationService->settings();
        $prefix = ($localizationSettings->localized_routes_enabled && $contentLocale !== $localizationSettings->default_locale)
            ? '/'.$contentLocale
            : '';

        $navPages = PublicPage::query()
            ->published()
            ->navVisible()
            ->ordered()
            ->get();

        $navItems = $navPages->map(function (PublicPage $page) use ($defaultSlug, $contentLocale, $prefix): array {
            $href = $page->slug === $defaultSlug
                ? ($prefix !== '' ? $prefix : '/')
                : $prefix.'/'.$page->slug;

            $title = $page->slug === $defaultSlug && $defaultSlug === 'home' && $contentLocale === 'en'
                ? 'Home'
                : $page->getTranslation('title', $contentLocale);

            return [
                'title' => $title,
                'href' => $href,
                'description' => $page->getTranslation('description', $contentLocale) ?? '',
            ];
        })->values()->all();

        return [
            'brandName' => $brandName,
            'tagline' => $this->settings->site_tagline ?: 'Modular Content & Operations Platform',
            'defaultEntrySlug' => $defaultSlug,
            'locale' => $contentLocale,
            'navItems' => $navItems,
            'footerColumns' => [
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
            ],
            'copyright' => '© '.date('Y').' '.$brandName.'. All rights reserved.',
        ];
    }

    private function recordPageView(Request $request, string $requestedSlug, string $resolvedSlug): void
    {
        PublicPageViewed::dispatch(
            requestedSlug: $requestedSlug,
            resolvedSlug: $resolvedSlug,
            ipAddress: IpFingerprintHelper::resolveIp($request),
            userAgent: IpFingerprintHelper::userAgentSignature($request),
            referer: $request->headers->get('referer'),
            isBot: false,
            riskScore: 0,
            statusCode: 200,
        );
    }
}
