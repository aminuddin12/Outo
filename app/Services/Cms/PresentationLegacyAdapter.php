<?php

namespace App\Services\Cms;

use App\Models\Cms\CmsLayoutConfig;
use App\Models\Cms\CmsNavigation;
use App\Models\Cms\CmsPresentationProfile;

class PresentationLegacyAdapter
{
    private const RHYTHM_TO_LAYOUT_DENSITY = [
        'compact' => 'compact',
        'default' => 'comfortable',
        'spacious' => 'spacious',
    ];

    private const RHYTHM_TO_SECTION_GAP = [
        'compact' => 'small',
        'default' => 'medium',
        'spacious' => 'large',
    ];

    private const STYLE_VARIANT_TO_NAV_HEADER = [
        'default' => 'brand_left',
        'brand_centered' => 'brand_centered',
        'brand_left' => 'brand_left',
        'brand_right' => 'brand_right',
        'minimal' => 'minimal',
        'mega_menu' => 'mega_menu',
    ];

    private const STYLE_VARIANT_TO_NAV_MOBILE = [
        'default' => 'drawer',
        'drawer' => 'drawer',
        'bottom_sheet' => 'bottom_sheet',
        'dropdown' => 'dropdown',
        'inline' => 'inline',
    ];

    public function __construct(
        private readonly PresentationSchemaRegistry $schemaRegistry,
    ) {}

    public function getSitePresentation(array $legacyData = []): array
    {
        $rhythm = $legacyData['public_rhythm'] ?? $this->getLegacyPublicRhythm();
        $density = self::RHYTHM_TO_LAYOUT_DENSITY[$rhythm] ?? 'comfortable';
        $sectionGap = self::RHYTHM_TO_SECTION_GAP[$rhythm] ?? 'medium';

        return [
            'theme' => $this->schemaRegistry->getDefaultValues(CmsPresentationProfile::SCOPE_SITE)['theme'],
            'layout' => array_merge(
                $this->schemaRegistry->getDefaultValues(CmsPresentationProfile::SCOPE_SITE)['layout'],
                ['density' => $density, 'section_gap' => $sectionGap],
            ),
        ];
    }

    public function getNavigationPresentation(?CmsNavigation $navigation = null): array
    {
        $styleVariant = $navigation?->style_variant ?? 'default';
        $headerVariant = self::STYLE_VARIANT_TO_NAV_HEADER[$styleVariant] ?? 'brand_left';
        $mobileVariant = self::STYLE_VARIANT_TO_NAV_MOBILE[$styleVariant] ?? 'drawer';

        return [
            'navigation' => array_merge(
                $this->schemaRegistry->getDefaultValues(CmsPresentationProfile::SCOPE_NAVIGATION)['navigation'],
                [
                    'header_variant' => $headerVariant,
                    'mobile_variant' => $mobileVariant,
                ],
            ),
        ];
    }

    public function getPageGroupPresentation(?string $pageGroupSlug = null): array
    {
        return $this->schemaRegistry->getDefaultValues(CmsPresentationProfile::SCOPE_PAGE_GROUP);
    }

    public function getPageTypePresentation(?string $pageType = null): array
    {
        return $this->schemaRegistry->getDefaultValues(CmsPresentationProfile::SCOPE_PAGE_TYPE);
    }

    public function getPagePresentation(?string $pageSlug = null): array
    {
        return $this->schemaRegistry->getDefaultValues(CmsPresentationProfile::SCOPE_PAGE);
    }

    public function resolvePresentationForPage(
        ?CmsNavigation $headerNavigation = null,
        ?CmsNavigation $footerNavigation = null,
        ?string $pageGroup = null,
        ?string $pageType = null,
    ): array {
        $legacyRhythm = $this->getLegacyPublicRhythm();
        $sitePresentation = $this->getSitePresentation(['public_rhythm' => $legacyRhythm]);
        $navPresentation = $this->getNavigationPresentation($headerNavigation);
        $groupPresentation = $this->getPageGroupPresentation($pageGroup);
        $typePresentation = $this->getPageTypePresentation($pageType);
        $pagePresentation = $this->getPagePresentation();

        return $this->mergePresentation([
            $sitePresentation,
            $navPresentation,
            $groupPresentation,
            $typePresentation,
            $pagePresentation,
        ]);
    }

    public function buildLegacyMappingReport(): array
    {
        $layoutConfig = CmsLayoutConfig::query()->where('module_key', 'pages')->first();
        $legacyRhythm = $layoutConfig?->public_rhythm ?? 'default';

        $navigations = CmsNavigation::query()->active()->get(['slug', 'style_variant', 'is_default']);
        $navigationMappings = [];
        foreach ($navigations as $nav) {
            $navigationMappings[] = [
                'navigation_slug' => $nav->slug,
                'legacy_style_variant' => $nav->style_variant ?? 'default',
                'mapped_header_variant' => self::STYLE_VARIANT_TO_NAV_HEADER[$nav->style_variant ?? 'default'] ?? 'brand_left',
                'mapped_mobile_variant' => self::STYLE_VARIANT_TO_NAV_MOBILE[$nav->style_variant ?? 'default'] ?? 'drawer',
                'is_default' => $nav->is_default,
            ];
        }

        $unmappedNavigations = array_filter($navigationMappings, fn (array $m) => $m['legacy_style_variant'] !== 'default'
            && ! isset(self::STYLE_VARIANT_TO_NAV_HEADER[$m['legacy_style_variant']]));

        return [
            'public_rhythm' => [
                'legacy_value' => $legacyRhythm,
                'mapped_density' => self::RHYTHM_TO_LAYOUT_DENSITY[$legacyRhythm] ?? 'comfortable',
                'mapped_section_gap' => self::RHYTHM_TO_SECTION_GAP[$legacyRhythm] ?? 'medium',
            ],
            'navigations' => $navigationMappings,
            'unmapped_count' => count($unmappedNavigations),
            'unmapped_items' => array_values($unmappedNavigations),
            'generated_at' => now()->toISOString(),
        ];
    }

    private function getLegacyPublicRhythm(): string
    {
        return CmsLayoutConfig::query()
            ->where('module_key', 'pages')
            ->value('public_rhythm') ?? 'default';
    }

    private function mergePresentation(array $presentations): array
    {
        $merged = [];

        foreach ($presentations as $presentation) {
            foreach ($presentation as $category => $values) {
                if (! isset($merged[$category]) || ! is_array($values) || ! is_array($merged[$category])) {
                    $merged[$category] = $values;
                } else {
                    $merged[$category] = array_merge($merged[$category], $values);
                }
            }
        }

        return $merged;
    }
}
