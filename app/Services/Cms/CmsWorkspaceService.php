<?php

namespace App\Services\Cms;

use App\Http\Resources\CmsLayoutConfigResource;
use App\Http\Resources\CmsNavigationResource;
use App\Http\Resources\CmsSectionResource;
use App\Http\Resources\MediaResource;
use App\Http\Resources\PublicAdSlotResource;
use App\Http\Resources\PublicPageResource;
use App\Models\Cms\CmsLayoutConfig;
use App\Models\Cms\CmsNavigation;
use App\Models\Cms\PublicAdSlot;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicPageEvent;
use App\Models\Cms\PublicSection;
use App\Models\System\PublicVisitLog;
use App\Services\System\LocalizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Tags\Tag;

class CmsWorkspaceService
{
    public function __construct(
        private readonly LocalizationService $localizationService,
    ) {}

    public function buildModule(string $module, Request $request): ?array
    {
        $definitions = $this->moduleDefinitions();

        if (! isset($definitions[$module])) {
            return null;
        }

        $layoutConfig = $this->resolveLayoutConfig($module, $request);
        $pages = PublicPage::withTrashed()
            ->with(['sections', 'tags', 'media', 'creator:id,name', 'updater:id,name', 'headerNavigation:id,name', 'footerNavigation:id,name'])
            ->ordered()
            ->get();

        $viewsBySlug = PublicVisitLog::query()
            ->selectRaw('resolved_slug, count(*) as total')
            ->whereNotNull('resolved_slug')
            ->groupBy('resolved_slug')
            ->pluck('total', 'resolved_slug');

        $pages->each(function (PublicPage $page) use ($viewsBySlug): void {
            $page->setAttribute('views_count', (int) ($viewsBySlug[$page->slug] ?? 0));
        });

        $activePages = $pages->filter(fn (PublicPage $page): bool => ! $page->trashed());
        $sections = PublicSection::query()
            ->with('page:id,title,slug')
            ->ordered()
            ->get();
        $navigations = CmsNavigation::query()
            ->withCount(['headerPages', 'footerPages'])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
        $media = Media::query()->latest()->limit(48)->get();
        $adSlots = PublicAdSlot::query()->prioritized()->get();
        $tags = Tag::query()->orderBy('order_column')->orderBy('name')->get();

        $definition = $definitions[$module];
        $kpis = $this->buildKpis($module, $activePages->count(), $activePages->where('is_published', true)->count(), $activePages->where('is_nav_visible', true)->count(), $sections, $navigations, $media, $adSlots, $tags);

        return [
            'module' => $definition,
            'layoutConfig' => $layoutConfig,
            'kpis' => $kpis,
            'pages' => PublicPageResource::collection($pages)->resolve($request),
            'sections' => CmsSectionResource::collection($sections)->resolve($request),
            'navigations' => CmsNavigationResource::collection($navigations)->resolve($request),
            'media' => MediaResource::collection($media)->resolve($request),
            'adSlots' => PublicAdSlotResource::collection($adSlots)->resolve($request),
            'tags' => $tags->map(function (Tag $tag): array {
                $usageCount = DB::table('taggables')->where('tag_id', $tag->id)->count();

                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'type' => $tag->type ?? 'default',
                    'usage_count' => $usageCount,
                ];
            })->values()->all(),
            'locales' => $this->localizationService->supportedLocaleCodes(),
            'pageInsights' => $this->buildPageInsights($pages, $viewsBySlug),
            'pageTracker' => $this->buildPageTracker(),
        ];
    }

    private function resolveLayoutConfig(string $module, Request $request): array
    {
        $config = CmsLayoutConfig::query()->where('module_key', $module)->first();

        if ($config instanceof CmsLayoutConfig) {
            return CmsLayoutConfigResource::make($config)->resolve($request);
        }

        return [
            'id' => null,
            'module_key' => $module,
            'kpi_columns_mobile' => 2,
            'kpi_columns_desktop' => 4,
            'density' => 'comfortable',
            'surface_variant' => 'elevated',
            'show_tabs' => $module !== 'sections' && $module !== 'navigation',
            'default_view_mode' => $module === 'sections' || $module === 'navigation' ? 'builder' : 'table',
            'visible_kpis' => ['slot-1', 'slot-2', 'slot-3', 'slot-4'],
            'visible_columns' => [],
            'public_rhythm' => 'default',
            'updated_by' => null,
            'updated_at' => null,
        ];
    }

    private function buildKpis(
        string $module,
        int $totalPages,
        int $publishedPages,
        int $navVisiblePages,
        Collection $sections,
        Collection $navigations,
        Collection $media,
        Collection $adSlots,
        Collection $tags,
    ): array {
        $draftPages = max($totalPages - $publishedPages, 0);
        $totalSections = $sections->count();
        $activeSections = $sections->where('is_active', true)->count();
        $coveredPages = $sections->pluck('public_page_id')->unique()->count();
        $totalMedia = $media->count();

        return match ($module) {
            'pages' => [
                ['id' => 'slot-1', 'title' => 'Total Pages', 'value' => (string) $totalPages, 'subtitle' => 'Stored in public_pages', 'badge' => 'Database'],
                ['id' => 'slot-2', 'title' => 'Published Live', 'value' => (string) $publishedPages, 'subtitle' => 'Accessible on public URLs', 'badge' => 'Live'],
                ['id' => 'slot-3', 'title' => 'Nav Visible', 'value' => (string) $navVisiblePages, 'subtitle' => 'Shown in public header menus', 'badge' => 'Navigation'],
                ['id' => 'slot-4', 'title' => 'Drafts & Blocks', 'value' => $draftPages.' / '.$totalSections, 'subtitle' => 'Draft pages & attached sections', 'badge' => 'Pipeline'],
            ],
            'sections' => [
                ['id' => 'slot-1', 'title' => 'Total Sections', 'value' => (string) $totalSections, 'subtitle' => 'Reusable page content blocks', 'badge' => 'Blocks'],
                ['id' => 'slot-2', 'title' => 'Active Blocks', 'value' => (string) $activeSections, 'subtitle' => 'Currently rendered publicly', 'badge' => 'Active'],
                ['id' => 'slot-3', 'title' => 'Pages Covered', 'value' => (string) $coveredPages, 'subtitle' => 'Distinct pages with sections', 'badge' => 'Linked'],
                ['id' => 'slot-4', 'title' => 'Media & Ad Slots', 'value' => $totalMedia.' / '.$adSlots->count(), 'subtitle' => 'Uploaded media & ad banners', 'badge' => 'Assets'],
            ],
            'navigation' => [
                ['id' => 'slot-1', 'title' => 'Nav Presets', 'value' => (string) $navigations->count(), 'subtitle' => 'Custom header & footer builds', 'badge' => 'Presets'],
                ['id' => 'slot-2', 'title' => 'Active Presets', 'value' => (string) $navigations->where('is_active', true)->count(), 'subtitle' => 'Available to assign per page', 'badge' => 'Ready'],
                ['id' => 'slot-3', 'title' => 'Total Nav Links', 'value' => (string) $navigations->sum(fn (CmsNavigation $nav): int => count($nav->nav_items ?? [])), 'subtitle' => 'Across all navigation presets', 'badge' => 'Menu'],
                ['id' => 'slot-4', 'title' => 'Assigned Pages', 'value' => (string) PublicPage::query()->whereNotNull('header_navigation_id')->orWhereNotNull('footer_navigation_id')->count(), 'subtitle' => 'Pages using custom menus', 'badge' => 'Bound'],
            ],
            default => [
                ['id' => 'slot-1', 'title' => 'Public Pages', 'value' => (string) $totalPages, 'subtitle' => 'Published & draft entries', 'badge' => 'Pages'],
                ['id' => 'slot-2', 'title' => 'Content Blocks', 'value' => (string) $totalSections, 'subtitle' => 'Structured section cards', 'badge' => 'Sections'],
                ['id' => 'slot-3', 'title' => 'Media Assets', 'value' => (string) $totalMedia, 'subtitle' => 'Optimized image uploads', 'badge' => 'Media'],
                ['id' => 'slot-4', 'title' => 'Tags & Taxonomies', 'value' => (string) $tags->count(), 'subtitle' => 'Categorized public tags', 'badge' => 'Tags'],
            ],
        };
    }

    private function moduleDefinitions(): array
    {
        return [
            'pages' => [
                'slug' => 'pages',
                'title' => 'Pages',
                'description' => 'Manage live public pages, SEO metadata, localized content, Excel import/export, and navigation presets.',
                'href' => '/cms/pages',
                'primaryActionLabel' => 'New Page',
                'summaryCards' => [],
                'workspace' => ['title' => 'Public Pages Directory', 'description' => 'Filter, edit, import/export, and publish pages.', 'layoutType' => 'table', 'columns' => [], 'rowCount' => 0],
            ],
            'sections' => [
                'slug' => 'sections',
                'title' => 'Sections',
                'description' => 'Design and organize reusable content cards with drag-and-drop ordering, rich editor, import/export, and optimized media.',
                'href' => '/cms/sections',
                'primaryActionLabel' => 'New Section',
                'summaryCards' => [],
                'workspace' => ['title' => 'Section Builder', 'description' => 'Drag-and-drop section cards.', 'layoutType' => 'blocks', 'columns' => [], 'rowCount' => 0],
            ],
            'navigation' => [
                'slug' => 'navigation',
                'title' => 'Navigation & Footers',
                'description' => 'Visually build reusable header navigations and multi-column footers and bind them to any public page.',
                'href' => '/cms/navigation',
                'primaryActionLabel' => 'New Navigation Preset',
                'summaryCards' => [],
                'workspace' => ['title' => 'Navigation & Footer Builder', 'description' => 'Compose custom headers and footers.', 'layoutType' => 'blocks', 'columns' => [], 'rowCount' => 0],
            ],
            'articles' => [
                'slug' => 'articles',
                'title' => 'Articles & News',
                'description' => 'Manage editorial feed sections, stories, and announcements sourced directly from the CMS database.',
                'href' => '/cms/articles',
                'primaryActionLabel' => 'New Article Block',
                'summaryCards' => [],
                'workspace' => ['title' => 'Editorial Feed Entries', 'description' => 'Published articles across CMS pages.', 'layoutType' => 'table', 'columns' => [], 'rowCount' => 0],
            ],
            'services' => [
                'slug' => 'services',
                'title' => 'Services',
                'description' => 'Organize service capability grids and product showcase cards across public landing pages.',
                'href' => '/cms/services',
                'primaryActionLabel' => 'New Service Block',
                'summaryCards' => [],
                'workspace' => ['title' => 'Service & Feature Blocks', 'description' => 'Service feature grids and showcases.', 'layoutType' => 'grid', 'columns' => [], 'rowCount' => 0],
            ],
            'media' => [
                'slug' => 'media',
                'title' => 'Media Library',
                'description' => 'Upload images with automatic WebP and thumbnail optimization via Spatie MediaLibrary.',
                'href' => '/cms/media',
                'primaryActionLabel' => 'Upload Media',
                'summaryCards' => [],
                'workspace' => ['title' => 'Optimized Media Assets', 'description' => 'Uploaded files and WebP conversions.', 'layoutType' => 'grid', 'columns' => [], 'rowCount' => 0],
            ],
            'taxonomies' => [
                'slug' => 'taxonomies',
                'title' => 'Categories & Tags',
                'description' => 'Audit and organize Spatie tags attached to public CMS pages and campaigns.',
                'href' => '/cms/taxonomies',
                'primaryActionLabel' => 'Manage Tags',
                'summaryCards' => [],
                'workspace' => ['title' => 'Public Taxonomy Registry', 'description' => 'All tags linked to CMS pages.', 'layoutType' => 'table', 'columns' => [], 'rowCount' => 0],
            ],
        ];
    }

    private function buildPageInsights(Collection $pages, Collection $viewsBySlug): array
    {
        $eventsBySlug = PublicPageEvent::query()
            ->selectRaw('slug, count(*) as events_count, avg(duration_ms) as avg_duration_ms, avg(scroll_depth) as avg_scroll_depth')
            ->groupBy('slug')
            ->get()
            ->keyBy('slug');

        $perPage = $pages->map(function (PublicPage $page) use ($viewsBySlug, $eventsBySlug): array {
            $eventStats = $eventsBySlug->get($page->slug);
            $status = $page->trashed() ? 'deleted' : ($page->status ?: ($page->is_published ? 'published' : 'draft'));
            $localesCount = count(array_filter($page->getTranslations('title'), fn (mixed $v): bool => filled($v)));

            return [
                'id' => $page->id,
                'slug' => $page->slug,
                'title' => $page->title,
                'status' => $status,
                'views' => (int) ($viewsBySlug[$page->slug] ?? 0),
                'events_count' => (int) ($eventStats?->events_count ?? 0),
                'avg_duration_ms' => (int) round((float) ($eventStats?->avg_duration_ms ?? 0)),
                'avg_scroll_depth' => (int) round((float) ($eventStats?->avg_scroll_depth ?? 0)),
                'sections_count' => $page->sections->count(),
                'locales_count' => $localesCount,
            ];
        })->values()->all();

        $statusDistribution = [
            'published' => $pages->filter(fn (PublicPage $p): bool => ! $p->trashed() && ($p->status === 'published' || ($p->status === null && $p->is_published)))->count(),
            'need_review' => $pages->filter(fn (PublicPage $p): bool => ! $p->trashed() && $p->status === 'need_review')->count(),
            'draft' => $pages->filter(fn (PublicPage $p): bool => ! $p->trashed() && ($p->status === 'draft' || ($p->status === null && ! $p->is_published)))->count(),
            'deleted' => $pages->filter(fn (PublicPage $p): bool => $p->trashed())->count(),
        ];

        return [
            'perPage' => $perPage,
            'statusDistribution' => $statusDistribution,
            'totalViews' => (int) $viewsBySlug->sum(),
        ];
    }

    private function buildPageTracker(): array
    {
        $events = PublicPageEvent::query()
            ->latest('id')
            ->limit(60)
            ->get();

        $byType = PublicPageEvent::query()
            ->selectRaw('event_type, count(*) as total')
            ->groupBy('event_type')
            ->pluck('total', 'event_type');

        $avgScrollDepth = (int) round((float) PublicPageEvent::query()
            ->where('event_type', 'scroll')
            ->whereNotNull('scroll_depth')
            ->avg('scroll_depth'));

        $avgDurationMs = (int) round((float) PublicPageEvent::query()
            ->where('duration_ms', '>', 0)
            ->avg('duration_ms'));

        $topSearches = PublicPageEvent::query()
            ->selectRaw('search_query, count(*) as total')
            ->where('event_type', 'search')
            ->whereNotNull('search_query')
            ->groupBy('search_query')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn (PublicPageEvent $row): array => [
                'query' => (string) $row->search_query,
                'count' => (int) $row->getAttribute('total'),
            ])->values()->all();

        $topTransitions = PublicPageEvent::query()
            ->selectRaw('from_slug, to_slug, count(*) as total')
            ->where('event_type', 'navigation')
            ->whereNotNull('from_slug')
            ->whereNotNull('to_slug')
            ->groupBy('from_slug', 'to_slug')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn (PublicPageEvent $row): array => [
                'from_slug' => (string) $row->from_slug,
                'to_slug' => (string) $row->to_slug,
                'count' => (int) $row->getAttribute('total'),
            ])->values()->all();

        $topClicks = PublicPageEvent::query()
            ->selectRaw('slug, target_label, count(*) as total')
            ->where('event_type', 'click')
            ->whereNotNull('target_label')
            ->groupBy('slug', 'target_label')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn (PublicPageEvent $row): array => [
                'slug' => (string) $row->slug,
                'target_label' => (string) $row->target_label,
                'count' => (int) $row->getAttribute('total'),
            ])->values()->all();

        return [
            'summary' => [
                'scroll' => (int) ($byType['scroll'] ?? 0),
                'click' => (int) ($byType['click'] ?? 0),
                'search' => (int) ($byType['search'] ?? 0),
                'navigation' => (int) ($byType['navigation'] ?? 0),
                'avg_scroll_depth' => $avgScrollDepth,
                'avg_duration_ms' => $avgDurationMs,
            ],
            'topClicks' => $topClicks,
            'topSearches' => $topSearches,
            'topTransitions' => $topTransitions,
            'events' => $events->map(fn (PublicPageEvent $event): array => [
                'id' => $event->id,
                'slug' => $event->slug,
                'event_type' => $event->event_type,
                'scroll_depth' => $event->scroll_depth,
                'target_label' => $event->target_label,
                'from_slug' => $event->from_slug,
                'to_slug' => $event->to_slug,
                'search_query' => $event->search_query,
                'duration_ms' => $event->duration_ms,
                'device_type' => $event->device_type,
                'locale' => $event->locale,
                'created_at' => $event->created_at?->toISOString(),
            ])->values()->all(),
        ];
    }
}
