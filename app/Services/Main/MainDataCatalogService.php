<?php

namespace App\Services\Main;

use App\Models\Cms\PublicAdSlot;
use App\Models\Cms\PublicPage;
use App\Models\System\ActivityLog;
use App\Models\System\BlockedIp;
use App\Models\System\PublicVisitLog;
use App\Services\System\LocalizationService;

class MainDataCatalogService
{
    public function __construct(
        private readonly LocalizationService $localizationService,
    ) {}

    public function build(): array
    {
        return [
            'catalog' => [
                [
                    'key' => 'section_overview',
                    'label' => 'Section Overview',
                    'description' => 'Default telemetry, records, and capabilities for the active section',
                ],
                [
                    'key' => 'public_traffic',
                    'label' => 'Public CMS & Traffic',
                    'description' => 'Live published page counts, public visits, and popular routes',
                ],
                [
                    'key' => 'ad_performance',
                    'label' => 'Ad Slots Performance',
                    'description' => 'Configured ad placements, impressions, clicks, and conversion rate',
                ],
                [
                    'key' => 'seo_localization',
                    'label' => 'SEO & Localization',
                    'description' => 'Active languages, sitemap status, and multi-language readiness',
                ],
                [
                    'key' => 'security_incidents',
                    'label' => 'Anti-Bot & Anti-DDoS',
                    'description' => 'Blocked IPs, throttled bursts, and automated firewall alerts',
                ],
            ],
            'datasets' => [
                'public_traffic' => $this->publicTrafficDataset(),
                'ad_performance' => $this->adPerformanceDataset(),
                'seo_localization' => $this->seoLocalizationDataset(),
                'security_incidents' => $this->securityIncidentsDataset(),
            ],
        ];
    }

    private function publicTrafficDataset(): array
    {
        $publishedCount = PublicPage::query()->published()->count();
        $totalVisits = PublicVisitLog::query()->count();
        $humanVisits = PublicVisitLog::query()->humans()->where('is_blocked', false)->count();
        $topPages = PublicPage::query()->published()->ordered()->limit(5)->get();

        $series = [];
        if ($totalVisits > 0 && $topPages->isNotEmpty()) {
            $tones = ['chart-1', 'chart-2', 'chart-3', 'chart-4', 'chart-5'];
            $maxHits = max(
                $topPages->map(fn (PublicPage $page): int => PublicVisitLog::query()->where('resolved_slug', $page->slug)->count())->max() ?? 0,
                1,
            );

            foreach ($topPages->values() as $index => $page) {
                $hits = PublicVisitLog::query()->where('resolved_slug', $page->slug)->count();
                if ($hits === 0) {
                    continue;
                }

                $series[] = [
                    'label' => '/'.$page->slug,
                    'value' => $hits,
                    'percentage' => (int) round(($hits / $maxHits) * 100),
                    'tone' => $tones[$index % 5],
                ];
            }
        }

        $rows = $topPages->map(fn (PublicPage $page): array => [
            'id' => 'pg-'.$page->id,
            'name' => $page->title,
            'meta' => '/'.$page->slug,
            'category' => 'PublicPage',
            'status' => $page->is_published ? 'Published' : 'Draft',
            'statusTone' => $page->is_published ? 'default' : 'outline',
            'updated' => $page->updated_at?->diffForHumans() ?? 'recently',
            'hint' => $page->description ?: 'Public CMS route',
        ])->values()->all();

        return [
            'highlights' => [
                ['title' => 'Published Pages', 'value' => (string) $publishedCount, 'change' => 'Live on public router', 'badge' => 'CMS', 'tooltipTitle' => 'Published Public Pages', 'tooltipDescription' => 'Active PublicPage records served by PublicPageController.'],
                ['title' => 'Public Visits', 'value' => (string) $totalVisits, 'change' => $humanVisits.' human sessions', 'badge' => 'Telemetry', 'tooltipTitle' => 'Visit Logs', 'tooltipDescription' => 'Recorded via TrackPublicVisitJob in database.'],
                ['title' => 'Human Ratio', 'value' => $totalVisits > 0 ? round(($humanVisits / $totalVisits) * 100).'%' : '0%', 'change' => 'Filtered by GuardPublicTraffic', 'badge' => 'Traffic', 'tooltipTitle' => 'Human Traffic Share', 'tooltipDescription' => 'Percentage of traffic passing Anti-Bot checks.'],
            ],
            'chart' => [
                'title' => 'Route Activity Breakdown',
                'description' => 'Observed database visits per published slug',
                'unit' => 'hits',
                'tooltipText' => 'Aggregated directly from PublicVisitLog database records.',
                'hasData' => $series !== [],
                'emptyMessage' => 'No public route visits recorded in the database yet.',
                'series' => $series,
            ],
            'table' => [
                'caption' => 'Published public CMS pages',
                'columns' => ['Page', 'Category', 'Status', 'Updated'],
                'rows' => $rows,
            ],
            'cards' => [
                ['title' => 'Dynamic Default Entry', 'description' => 'Switch / cleanly between home, promo, or campaign slugs.', 'badge' => 'Routing', 'group' => 'Routing'],
                ['title' => 'Async Telemetry', 'description' => 'Non-blocking queue job records visitor metrics.', 'badge' => 'Queue', 'group' => 'Performance'],
            ],
        ];
    }

    private function adPerformanceDataset(): array
    {
        $slots = PublicAdSlot::query()->prioritized()->get();
        $totalImpressions = (int) $slots->sum('impressions_count');
        $totalClicks = (int) $slots->sum('clicks_count');
        $activeSlots = $slots->where('is_active', true)->count();

        $series = [];
        if ($totalImpressions > 0) {
            $tones = ['chart-1', 'chart-2', 'chart-3', 'chart-4', 'chart-5'];
            $maxImpressions = max((int) $slots->max('impressions_count'), 1);

            foreach ($slots->take(5)->values() as $index => $slot) {
                $impressions = (int) $slot->impressions_count;
                if ($impressions === 0) {
                    continue;
                }

                $series[] = [
                    'label' => $slot->key,
                    'value' => $impressions,
                    'percentage' => (int) round(($impressions / $maxImpressions) * 100),
                    'tone' => $tones[$index % 5],
                ];
            }
        }

        $rows = $slots->map(fn (PublicAdSlot $slot): array => [
            'id' => 'ad-'.$slot->id,
            'name' => $slot->name,
            'meta' => $slot->placement,
            'category' => $slot->format,
            'status' => $slot->is_active ? 'Active' : 'Paused',
            'statusTone' => $slot->is_active ? 'default' : 'secondary',
            'updated' => $slot->clicks_count.' clicks',
            'hint' => $slot->target_url,
        ])->values()->all();

        return [
            'highlights' => [
                ['title' => 'Active Ad Slots', 'value' => (string) $activeSlots, 'change' => $slots->count().' configured total', 'badge' => 'Placements', 'tooltipTitle' => 'Active Ad Slots', 'tooltipDescription' => 'Scheduled banners currently eligible on public pages.'],
                ['title' => 'Impressions', 'value' => number_format($totalImpressions), 'change' => 'Tracked server-side', 'badge' => 'Reach', 'tooltipTitle' => 'Slot Impressions', 'tooltipDescription' => 'Total public views of active slots.'],
                ['title' => 'Outbound Clicks', 'value' => number_format($totalClicks), 'change' => 'Via /ads/{slot}/visit', 'badge' => 'Engagement', 'tooltipTitle' => 'Ad Clicks', 'tooltipDescription' => 'Measured via AdSlotClickController.'],
            ],
            'chart' => [
                'title' => 'Impressions by Ad Slot',
                'description' => 'Real database impression volume per configured slot',
                'unit' => 'views',
                'tooltipText' => 'Shows actual impressions tracked by AdSlotService.',
                'hasData' => $series !== [],
                'emptyMessage' => 'No ad impressions recorded in the database yet.',
                'series' => $series,
            ],
            'table' => [
                'caption' => 'Configured sponsored ad slots',
                'columns' => ['Slot', 'Format', 'Status', 'Clicks'],
                'rows' => $rows,
            ],
            'cards' => [
                ['title' => 'Placement Scheduling', 'description' => 'Header banners, inline cards, and footer slots with start/end windows.', 'badge' => 'Schedule', 'group' => 'Delivery'],
                ['title' => 'Localized Copy', 'description' => 'Ad headlines and badges adapt to visitor language automatically.', 'badge' => 'i18n', 'group' => 'Localization'],
            ],
        ];
    }

    private function seoLocalizationDataset(): array
    {
        $settings = $this->localizationService->settings();
        $catalog = $this->localizationService->supportedLocalesCatalog();
        $localesCount = count($catalog);

        $series = array_map(function (array $locale, int $index): array {
            $tones = ['chart-1', 'chart-2', 'chart-3', 'chart-4', 'chart-5'];

            return [
                'label' => strtoupper($locale['code']).' ('.$locale['name'].')',
                'value' => $locale['installed'] ? 100 : 40,
                'percentage' => $locale['installed'] ? 100 : 40,
                'tone' => $tones[$index % 5],
            ];
        }, array_slice($catalog, 0, 5), array_keys(array_slice($catalog, 0, 5)));

        $rows = array_map(fn (array $locale): array => [
            'id' => 'loc-'.$locale['code'],
            'name' => $locale['native'].' ('.$locale['name'].')',
            'meta' => '/'.$locale['code'],
            'category' => $locale['isDefault'] ? 'Default' : 'Secondary',
            'status' => $locale['installed'] ? 'Synced' : 'Pending Sync',
            'statusTone' => $locale['installed'] ? 'default' : 'outline',
            'updated' => $locale['regional'],
            'hint' => 'Laravel Lang & Spatie Translatable',
        ], $catalog);

        return [
            'highlights' => [
                ['title' => 'Supported Locales', 'value' => (string) $localesCount, 'change' => 'Default: '.strtoupper($settings->default_locale), 'badge' => 'i18n', 'tooltipTitle' => 'Active Locales', 'tooltipDescription' => 'Languages managed via LocalizationSettings.'],
                ['title' => 'Auto-Detection', 'value' => $settings->auto_detect_locale ? 'Active' : 'Off', 'change' => 'Browser & GeoIP', 'badge' => 'Smart', 'tooltipTitle' => 'Visitor Auto-Detect', 'tooltipDescription' => 'Switches locale cleanly for international visitors.'],
                ['title' => 'Localized Routes', 'value' => $settings->localized_routes_enabled ? 'Enabled' : 'Disabled', 'change' => '/{locale}/{slug}', 'badge' => 'SEO', 'tooltipTitle' => 'Prefixed URLs', 'tooltipDescription' => 'Alternates indexed inside /sitemap.xml.'],
            ],
            'chart' => [
                'title' => 'Language Pack Readiness',
                'description' => 'Synchronization status across active locales',
                'unit' => '%',
                'tooltipText' => 'Reflects installed Laravel Lang packs.',
                'hasData' => $series !== [],
                'emptyMessage' => 'No locales configured in database.',
                'series' => $series,
            ],
            'table' => [
                'caption' => 'Active system locales',
                'columns' => ['Language', 'Role', 'Status', 'Regional'],
                'rows' => $rows,
            ],
            'cards' => [
                ['title' => 'UI Localization', 'description' => 'Laravel validation, auth, and feedback dialogs translated via Laravel Lang.', 'badge' => 'UI', 'group' => 'Interface'],
                ['title' => 'Content Translation', 'description' => 'Public pages, sections, SEO tags, and ads translated via Spatie Translatable.', 'badge' => 'Content', 'group' => 'CMS'],
            ],
        ];
    }

    private function securityIncidentsDataset(): array
    {
        $blockedCount = BlockedIp::query()->active()->count();
        $blockedHits = PublicVisitLog::query()->blocked()->count();
        $botHits = PublicVisitLog::query()->bots()->count();
        $securityEvents = ActivityLog::query()->where('log_name', 'security')->count();

        $totalEvents = $blockedCount + $blockedHits + $botHits + $securityEvents;
        $series = [];

        if ($totalEvents > 0) {
            $maxEvent = max($blockedCount, $blockedHits, $botHits, $securityEvents, 1);
            $rawSeries = [
                ['label' => 'Active IP Bans', 'value' => $blockedCount, 'tone' => 'chart-1'],
                ['label' => 'Blocked Hits', 'value' => $blockedHits, 'tone' => 'chart-2'],
                ['label' => 'Bot Signatures', 'value' => $botHits, 'tone' => 'chart-3'],
                ['label' => 'Audit Logs', 'value' => $securityEvents, 'tone' => 'chart-4'],
            ];

            foreach ($rawSeries as $item) {
                if ($item['value'] > 0) {
                    $item['percentage'] = (int) round(($item['value'] / $maxEvent) * 100);
                    $series[] = $item;
                }
            }
        }

        $blockedRows = BlockedIp::query()->latest()->limit(5)->get()->map(fn (BlockedIp $ip): array => [
            'id' => 'ip-'.$ip->id,
            'name' => $ip->ip_address,
            'meta' => $ip->reason,
            'category' => $ip->is_permanent ? 'Permanent' : 'Timed',
            'status' => $ip->isCurrentlyBlocked() ? 'Blocked' : 'Expired',
            'statusTone' => $ip->isCurrentlyBlocked() ? 'default' : 'outline',
            'updated' => $ip->hit_count.' hits',
            'hint' => $ip->user_agent ?: 'Automated client',
        ])->values()->all();

        return [
            'highlights' => [
                ['title' => 'Active Blocked IPs', 'value' => (string) $blockedCount, 'change' => 'Auto-ban + manual', 'badge' => 'Firewall', 'tooltipTitle' => 'Blocked IPs', 'tooltipDescription' => 'Current active records in blocked_ips table.'],
                ['title' => 'Blocked Requests', 'value' => (string) $blockedHits, 'change' => $botHits.' flagged bots', 'badge' => 'Shield', 'tooltipTitle' => 'Rejected Traffic', 'tooltipDescription' => 'Bots and DDoS bursts stopped by GuardPublicTraffic.'],
                ['title' => 'Audit Alerts', 'value' => (string) $securityEvents, 'change' => 'Spatie Activitylog', 'badge' => 'Audit', 'tooltipTitle' => 'Security Logs', 'tooltipDescription' => 'Security incidents recorded in activity_log.'],
            ],
            'chart' => [
                'title' => 'Security Telemetry',
                'description' => 'Observed shielding activity breakdown from database',
                'unit' => 'events',
                'tooltipText' => 'Counts from BlockedIp, PublicVisitLog, and ActivityLog.',
                'hasData' => $series !== [],
                'emptyMessage' => 'No blocked IPs or security incidents recorded in database.',
                'series' => $series,
            ],
            'table' => [
                'caption' => 'Recent blocked IPs',
                'columns' => ['IP Address', 'Type', 'Status', 'Volume'],
                'rows' => $blockedRows,
            ],
            'cards' => [
                ['title' => 'Anti-Bot Inspection', 'description' => 'Blocks curl, Scrapy, empty User-Agent, and automated scanner headers.', 'badge' => 'HTTP 403', 'group' => 'Security'],
                ['title' => 'Burst DDoS Limiter', 'description' => 'Throttles high-frequency floods and bans repeat offenders automatically.', 'badge' => 'HTTP 429', 'group' => 'Security'],
            ],
        ];
    }
}
