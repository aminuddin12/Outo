<?php

namespace App\Services\Analitics;

use App\Helpers\IpFingerprintHelper;
use App\Models\Cms\PublicPage;
use App\Models\Cms\PublicPageEvent;
use App\Models\System\ActivityLog;
use App\Models\System\ApiAccessLog;
use App\Models\System\BlockedIp;
use App\Models\System\PublicVisitLog;
use App\Models\System\SystemErrorLog;
use App\Models\System\UserAuthLog;
use App\Models\User\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AnaliticsQueryService
{
    public function __construct(
        private readonly VisitorEnrichmentService $visitorEnrichmentService,
    ) {}

    public function buildModule(string $section, Request $request): ?array
    {
        $definitions = $this->sectionDefinitions();

        if (! isset($definitions[$section])) {
            return null;
        }

        $filters = [
            'from_date' => $request->query('from_date'),
            'to_date' => $request->query('to_date'),
            'slug' => $request->query('slug'),
            'continent' => $request->query('continent'),
            'country' => $request->query('country'),
            'region' => $request->query('region'),
            'city' => $request->query('city'),
            'district' => $request->query('district'),
            'village' => $request->query('village'),
            'geo_source' => $request->query('geo_source'),
        ];

        $sectionData = match ($section) {
            'overview' => $this->buildOverviewPayload($filters),
            'cms-reports' => $this->buildCmsReportsPayload($filters),
            'system-reports' => $this->buildSystemReportsPayload($filters),
            'tracking-records' => $this->buildTrackingRecordsPayload($filters),
            default => [],
        };

        return [
            'section' => $definitions[$section],
            'kpis' => $sectionData['kpis'] ?? [],
            'overviewData' => $section === 'overview' ? $sectionData : null,
            'cmsReports' => $section === 'cms-reports' ? $sectionData : null,
            'systemReports' => $section === 'system-reports' ? $sectionData : null,
            'trackingRecords' => $section === 'tracking-records' ? $sectionData : null,
        ];
    }

    public function buildOverviewPayload(array $filters = []): array
    {
        $fromDate = $this->parseDateFilter($filters['from_date'] ?? null, startOfDay: true);
        $toDate = $this->parseDateFilter($filters['to_date'] ?? null, startOfDay: false);

        $visitsQuery = PublicVisitLog::query();
        $eventsQuery = PublicPageEvent::query();
        $apiQuery = ApiAccessLog::query()->ofScope('cms');
        $authQuery = UserAuthLog::query();
        $errorQuery = SystemErrorLog::query();

        if ($fromDate !== null) {
            $visitsQuery->where('visited_at', '>=', $fromDate);
            $eventsQuery->where('created_at', '>=', $fromDate);
            $apiQuery->where('occurred_at', '>=', $fromDate);
            $authQuery->where('occurred_at', '>=', $fromDate);
            $errorQuery->where('occurred_at', '>=', $fromDate);
        }

        if ($toDate !== null) {
            $visitsQuery->where('visited_at', '<=', $toDate);
            $eventsQuery->where('created_at', '<=', $toDate);
            $apiQuery->where('occurred_at', '<=', $toDate);
            $authQuery->where('occurred_at', '<=', $toDate);
            $errorQuery->where('occurred_at', '<=', $toDate);
        }

        $visits = $visitsQuery->orderByDesc('visited_at')->limit(500)->get()->toBase();
        $events = $eventsQuery->orderByDesc('id')->limit(500)->get()->toBase();
        $apiLogs = $apiQuery->orderByDesc('occurred_at')->limit(500)->get()->toBase();

        $totalVisits = $visits->count();
        $realHumanVisits = $visits->filter(fn (PublicVisitLog $v): bool => ! $v->is_bot && ! $v->is_blocked)->count();
        $botVisits = $visits->where('is_bot', true)->count();
        $blockedVisits = $visits->where('is_blocked', true)->count();

        $registeredIpHashes = $visits->whereNotNull('user_id')->pluck('ip_hash')
            ->merge($events->whereNotNull('user_id')->pluck('ip_hash'))
            ->filter()
            ->unique();

        $registeredRecords = $visits->whereNotNull('user_id')->count() + $events->whereNotNull('user_id')->count();
        $guestRecords = ($totalVisits + $events->count()) - $registeredRecords;

        $avgDurationMs = (int) round((float) (clone $eventsQuery)->where('duration_ms', '>', 0)->avg('duration_ms'));
        $avgScrollDepth = (int) round((float) (clone $eventsQuery)->whereNotNull('scroll_depth')->avg('scroll_depth'));

        $cmsApiTotal = $apiLogs->count();
        $cmsApiAvgLatencyMs = (int) round((float) ($apiLogs->avg('duration_ms') ?? 0));

        $dailySeries = collect(range(6, 0))
            ->map(function (int $daysAgo) use ($visits, $events, $apiLogs): array {
                $day = now()->subDays($daysAgo)->format('Y-m-d');
                $label = now()->subDays($daysAgo)->format('M d');

                $dayVisits = $visits->filter(
                    fn (PublicVisitLog $v): bool => ($v->visited_at ?? $v->created_at)?->format('Y-m-d') === $day && ! $v->is_bot,
                )->count();
                $dayEvents = $events->filter(
                    fn (PublicPageEvent $e): bool => ($e->occurred_at ?? $e->created_at)?->format('Y-m-d') === $day,
                )->count();
                $dayApi = $apiLogs->filter(
                    fn (ApiAccessLog $a): bool => ($a->occurred_at ?? $a->created_at)?->format('Y-m-d') === $day,
                )->count();

                return [
                    'label' => $label,
                    'value' => $dayVisits + $dayEvents + $dayApi,
                ];
            });

        $locationCounts = $visits
            ->map(fn (PublicVisitLog $v): string => trim(($v->city ?: 'Unknown').', '.($v->country_code ?: 'US'), ', '))
            ->merge($events->map(fn (PublicPageEvent $e): string => trim(($e->city ?: 'Unknown').', '.($e->country_code ?: 'US'), ', ')))
            ->countBy()
            ->sortDesc()
            ->take(6);

        $geoSourceCounts = $visits->pluck('geo_source')
            ->merge($events->pluck('geo_source'))
            ->map(fn (mixed $s): string => match ((string) $s) {
                'browser_gps' => 'Browser GPS',
                'ip_geo' => 'Open-Source IP Geo',
                'proxy_header' => 'Proxy Geo Header',
                default => 'Timezone Fallback',
            })
            ->countBy()
            ->sortDesc();

        $deviceCounts = $visits->pluck('device_type')
            ->merge($events->pluck('device_type'))
            ->map(fn (mixed $d): string => Str::headline((string) ($d ?: 'desktop')))
            ->countBy()
            ->sortDesc();

        $browserCounts = $visits->pluck('browser')
            ->merge($events->pluck('browser'))
            ->filter(fn (mixed $b): bool => is_string($b) && $b !== '' && $b !== 'Unknown')
            ->countBy()
            ->sortDesc()
            ->take(6);

        $osCounts = $visits->pluck('os')
            ->merge($events->pluck('os'))
            ->filter(fn (mixed $o): bool => is_string($o) && $o !== '' && $o !== 'Unknown')
            ->countBy()
            ->sortDesc()
            ->take(6);

        $pagesReports = collect($this->buildPagesReports($fromDate, $toDate, null));

        $pageViewsCounts = $pagesReports
            ->sortByDesc('views')
            ->take(7)
            ->mapWithKeys(fn (array $p): array => [('/'.$p['slug']) => (int) $p['views']]);

        $pageDurationCounts = $pagesReports
            ->sortByDesc('avg_duration_ms')
            ->take(7)
            ->mapWithKeys(fn (array $p): array => [('/'.$p['slug']) => (int) round(((int) $p['avg_duration_ms']) / 1000)]);

        $pageScrollCounts = $pagesReports
            ->sortByDesc('avg_scroll_depth')
            ->take(7)
            ->mapWithKeys(fn (array $p): array => [('/'.$p['slug']) => (int) $p['avg_scroll_depth']]);

        $actionCounts = $visits->map(fn (PublicVisitLog $v): string => Str::headline((string) ($v->action_name ?: 'page_view')))
            ->merge($events->map(fn (PublicPageEvent $e): string => Str::headline((string) $e->event_type)))
            ->countBy()
            ->sortDesc()
            ->take(8);

        $languageCounts = $visits->pluck('language')
            ->merge($events->pluck('locale'))
            ->filter(fn (mixed $l): bool => is_string($l) && $l !== '')
            ->map(fn (string $l): string => Str::upper($l))
            ->countBy()
            ->sortDesc()
            ->take(6);

        $apiEndpointCounts = $apiLogs
            ->map(fn (ApiAccessLog $a): string => $a->method.' '.$a->path)
            ->countBy()
            ->sortDesc()
            ->take(7);

        $apiMethodCounts = $apiLogs
            ->map(fn (ApiAccessLog $a): string => $a->method.' ('.(int) floor($a->status_code / 100).'xx)')
            ->countBy()
            ->sortDesc();

        $backendErrorsCount = (clone $errorQuery)->where('source', 'backend')->count();
        $frontendErrorsCount = (clone $errorQuery)->where('source', 'frontend')->count();
        $authLoginSuccess = (clone $authQuery)->where('event_type', 'login')->count();
        $authFailedCount = (clone $authQuery)->where('event_type', 'failed_login')->count();
        $blockedIpsCount = BlockedIp::query()->count();

        $gpsVerifiedCount = $visits->where('geo_source', 'browser_gps')->count()
            + $events->where('geo_source', 'browser_gps')->count();

        return [
            'kpis' => [
                [
                    'id' => 'ov-real-visits',
                    'title' => 'Real Human Visits',
                    'value' => (string) $realHumanVisits,
                    'subtitle' => $botVisits.' bot & '.$blockedVisits.' blocked traffic filtered',
                    'badge' => 'Traffic',
                ],
                [
                    'id' => 'ov-registered-guest',
                    'title' => 'Registered vs Guest',
                    'value' => $registeredRecords.' / '.$guestRecords,
                    'subtitle' => $registeredIpHashes->count().' signed-in sessions & '.$authLoginSuccess.' logins',
                    'badge' => 'Audience',
                ],
                [
                    'id' => 'ov-avg-duration',
                    'title' => 'Avg Dwell & Depth',
                    'value' => number_format($avgDurationMs / 1000, 1).'s / '.$avgScrollDepth.'%',
                    'subtitle' => 'Average reading duration and page scroll engagement',
                    'badge' => 'Engagement',
                ],
                [
                    'id' => 'ov-cms-api',
                    'title' => 'CMS API Accesses',
                    'value' => (string) $cmsApiTotal,
                    'subtitle' => 'Avg API latency '.$cmsApiAvgLatencyMs.' ms across CMS endpoints',
                    'badge' => 'API Usage',
                ],
            ],
            'summaryStats' => [
                'totalVisits' => $totalVisits,
                'realHumanVisits' => $realHumanVisits,
                'botVisits' => $botVisits,
                'blockedVisits' => $blockedVisits,
                'registeredRecords' => $registeredRecords,
                'guestRecords' => $guestRecords,
                'registeredUsersTotal' => User::query()->count(),
                'authLoginsTotal' => $authLoginSuccess,
                'avgDurationMs' => $avgDurationMs,
                'avgScrollDepth' => $avgScrollDepth,
                'cmsApiTotal' => $cmsApiTotal,
                'cmsApiAvgLatencyMs' => $cmsApiAvgLatencyMs,
                'gpsVerifiedCount' => $gpsVerifiedCount,
                'totalEvents' => $events->count(),
            ],
            'charts' => [
                'trafficTrend' => [
                    'title' => '7-Day Telemetry & API Trend',
                    'description' => 'Combined daily volume of real visits, behavior actions, and CMS API calls',
                    'unit' => 'hits',
                    'tooltipText' => 'Aggregated across public_visit_logs, public_page_events, and api_access_logs',
                    'hasData' => $dailySeries->sum('value') > 0,
                    'series' => $this->mapChartSeries($dailySeries->pluck('value', 'label')),
                ],
                'visitorAuthSplit' => [
                    'title' => 'Registered vs Non-Login Visitors',
                    'description' => 'Comparison between authenticated users, guest visitors, and auth events',
                    'unit' => 'records',
                    'tooltipText' => 'Tracks user_id presence on visits/events alongside UserAuthLog sessions',
                    'hasData' => ($registeredRecords + $guestRecords + $authLoginSuccess + $authFailedCount) > 0,
                    'series' => $this->mapChartSeries(collect([
                        'Registered Activity' => $registeredRecords,
                        'Non-Login Guest Activity' => $guestRecords,
                        'Successful Logins' => $authLoginSuccess,
                        'Failed Logins' => $authFailedCount,
                    ])->filter(fn (int $val): bool => $val > 0)),
                ],
                'realVisitsVsBots' => [
                    'title' => 'Real Traffic vs Bot & API Hits',
                    'description' => 'Genuine human visits contrasted with automated bots, blocked requests, and CMS API calls',
                    'unit' => 'requests',
                    'tooltipText' => 'Separates verified human traffic from GuardPublicTraffic detections and CMS API access',
                    'hasData' => ($realHumanVisits + $botVisits + $blockedVisits + $cmsApiTotal) > 0,
                    'series' => $this->mapChartSeries(collect([
                        'Real Human Visits' => $realHumanVisits,
                        'CMS API Access' => $cmsApiTotal,
                        'Bot Traffic' => $botVisits,
                        'Blocked Requests' => $blockedVisits,
                    ])->filter(fn (int $val): bool => $val > 0)),
                ],
                'accessLocations' => [
                    'title' => 'Top Access Locations',
                    'description' => 'Most active visitor cities and countries resolved from telemetry',
                    'unit' => 'hits',
                    'tooltipText' => 'Uses browser GPS coordinates when granted, or GeoIP / timezone fallback',
                    'hasData' => $locationCounts->isNotEmpty(),
                    'series' => $this->mapChartSeries($locationCounts),
                ],
                'geoPrecision' => [
                    'title' => 'Location Accuracy Sources',
                    'description' => 'Distribution between high-precision browser GPS and IP/timezone resolution',
                    'unit' => 'records',
                    'tooltipText' => 'Shows how many records hold verified browser GPS versus fallback sources',
                    'hasData' => $geoSourceCounts->isNotEmpty(),
                    'series' => $this->mapChartSeries($geoSourceCounts),
                ],
                'devices' => [
                    'title' => 'Visitor Device Types',
                    'description' => 'Desktop, mobile, tablet, and crawler distribution across tracked traffic',
                    'unit' => 'sessions',
                    'tooltipText' => 'Parsed using User-Agent analysis and viewport metrics',
                    'hasData' => $deviceCounts->isNotEmpty(),
                    'series' => $this->mapChartSeries($deviceCounts),
                ],
                'browsers' => [
                    'title' => 'Top Browsers',
                    'description' => 'Most frequently used web browsers among visitors',
                    'unit' => 'hits',
                    'tooltipText' => 'Extracted from User-Agent headers',
                    'hasData' => $browserCounts->isNotEmpty(),
                    'series' => $this->mapChartSeries($browserCounts),
                ],
                'operatingSystems' => [
                    'title' => 'Operating Systems',
                    'description' => 'Platform breakdown across macOS, Windows, iOS, Android, and Linux',
                    'unit' => 'hits',
                    'tooltipText' => 'Extracted from User-Agent platform detection',
                    'hasData' => $osCounts->isNotEmpty(),
                    'series' => $this->mapChartSeries($osCounts),
                ],
                'pagePerformanceViews' => [
                    'title' => 'Page Performance (Visits)',
                    'description' => 'Total public page views ranked by slug',
                    'unit' => 'views',
                    'tooltipText' => 'Calculated from public_visit_logs per page slug',
                    'hasData' => $pageViewsCounts->sum() > 0,
                    'series' => $this->mapChartSeries($pageViewsCounts),
                ],
                'averageDurationPerPage' => [
                    'title' => 'Average Duration Per Page',
                    'description' => 'Mean active dwell time in seconds across tracked pages',
                    'unit' => 'sec',
                    'tooltipText' => 'Averaged from recorded page duration_ms telemetry',
                    'hasData' => $pageDurationCounts->sum() > 0,
                    'series' => $this->mapChartSeries($pageDurationCounts),
                ],
                'pagePerformanceScroll' => [
                    'title' => 'Page Scroll Engagement',
                    'description' => 'Average scroll depth percentage reached on each page',
                    'unit' => '%',
                    'tooltipText' => 'Averaged from visitor scroll depth milestones',
                    'hasData' => $pageScrollCounts->sum() > 0,
                    'series' => $this->mapChartSeries($pageScrollCounts),
                ],
                'behaviorActions' => [
                    'title' => 'Tracked Visitor Actions',
                    'description' => 'Breakdown of scroll, click, refresh, inspect element, console input, and GPS events',
                    'unit' => 'events',
                    'tooltipText' => 'Includes browser reload, inspect element, console input, and telemetry actions',
                    'hasData' => $actionCounts->isNotEmpty(),
                    'series' => $this->mapChartSeries($actionCounts),
                ],
                'cmsApiEndpoints' => [
                    'title' => 'Top CMS API Endpoints',
                    'description' => 'Most requested CMS API routes captured in real time',
                    'unit' => 'calls',
                    'tooltipText' => 'Recorded by TrackCmsApiAccess middleware on /api/v1/cms/*',
                    'hasData' => $apiEndpointCounts->isNotEmpty(),
                    'series' => $this->mapChartSeries($apiEndpointCounts),
                ],
                'cmsApiMethods' => [
                    'title' => 'CMS API Methods & Status',
                    'description' => 'Distribution of HTTP verbs and status families across CMS API traffic',
                    'unit' => 'calls',
                    'tooltipText' => 'Aggregated from api_access_logs by method and HTTP status code',
                    'hasData' => $apiMethodCounts->isNotEmpty(),
                    'series' => $this->mapChartSeries($apiMethodCounts),
                ],
                'languages' => [
                    'title' => 'Visitor Languages',
                    'description' => 'Active UI/content language codes detected across visitor sessions',
                    'unit' => 'hits',
                    'tooltipText' => 'Resolved from active localization and Accept-Language headers',
                    'hasData' => $languageCounts->isNotEmpty(),
                    'series' => $this->mapChartSeries($languageCounts),
                ],
                'systemHealth' => [
                    'title' => 'System & Security Health',
                    'description' => 'Summary of backend/frontend runtime errors, firewall bans, and auth failures',
                    'unit' => 'events',
                    'tooltipText' => 'Combined from system_error_logs, blocked_ips, and user_auth_logs',
                    'hasData' => ($backendErrorsCount + $frontendErrorsCount + $blockedIpsCount + $authFailedCount) > 0,
                    'series' => $this->mapChartSeries(collect([
                        'Backend Errors' => $backendErrorsCount,
                        'Frontend Errors' => $frontendErrorsCount,
                        'Blocked IPs' => $blockedIpsCount,
                        'Auth Failures' => $authFailedCount,
                    ])->filter(fn (int $val): bool => $val > 0)),
                ],
            ],
            'generatedAt' => now()->toISOString(),
        ];
    }

    public function buildCmsReportsPayload(array $filters = []): array
    {
        $fromDate = $this->parseDateFilter($filters['from_date'] ?? null, startOfDay: true);
        $toDate = $this->parseDateFilter($filters['to_date'] ?? null, startOfDay: false);
        $slugFilter = is_string($filters['slug'] ?? null) && $filters['slug'] !== '' && $filters['slug'] !== 'all'
            ? $filters['slug']
            : null;

        $visitsQuery = PublicVisitLog::query()->with('user:id,name,email');
        $eventsQuery = PublicPageEvent::query()->with('user:id,name,email');

        if ($fromDate !== null) {
            $visitsQuery->where('visited_at', '>=', $fromDate);
            $eventsQuery->where('created_at', '>=', $fromDate);
        }

        if ($toDate !== null) {
            $visitsQuery->where('visited_at', '<=', $toDate);
            $eventsQuery->where('created_at', '<=', $toDate);
        }

        if ($slugFilter !== null) {
            $visitsQuery->where('resolved_slug', $slugFilter);
            $eventsQuery->where('slug', $slugFilter);
        }

        $visits = $visitsQuery->orderByDesc('visited_at')->orderByDesc('id')->limit(300)->get();
        $events = $eventsQuery->orderByDesc('id')->limit(300)->get();

        $totalVisitsCount = (clone $visitsQuery)->count();
        $uniqueVisitorsCount = (clone $visitsQuery)->distinct('ip_hash')->count('ip_hash');
        $totalEventsCount = (clone $eventsQuery)->count();
        $avgScrollDepth = (int) round((float) (clone $eventsQuery)->whereNotNull('scroll_depth')->avg('scroll_depth'));
        $avgDurationMs = (int) round((float) (clone $eventsQuery)->where('duration_ms', '>', 0)->avg('duration_ms'));
        $recent15mVisits = PublicVisitLog::query()->where('visited_at', '>=', now()->subMinutes(15))->count();
        $recent15mEvents = PublicPageEvent::query()->where('created_at', '>=', now()->subMinutes(15))->count();
        $blockedCount = (clone $visitsQuery)->where('is_blocked', true)->count();

        $rawTimeline = collect($this->mergeVisitorTimeline($visits, $events));
        $allReports = $this->groupTimelineByIp($rawTimeline);
        $pagesReports = $this->buildPagesReports($fromDate, $toDate, $slugFilter);

        $availableSlugs = PublicPage::query()
            ->ordered()
            ->pluck('slug')
            ->merge($visits->pluck('resolved_slug'))
            ->merge($events->pluck('slug'))
            ->filter(fn (mixed $s): bool => is_string($s) && $s !== '')
            ->unique()
            ->values()
            ->all();

        return [
            'kpis' => [
                [
                    'id' => 'cms-visits',
                    'title' => 'Total Visits & Visitors',
                    'value' => $totalVisitsCount.' / '.$uniqueVisitorsCount,
                    'subtitle' => 'Recorded page views and unique visitor fingerprints',
                    'badge' => 'Live Visits',
                ],
                [
                    'id' => 'cms-actions',
                    'title' => 'Visitor Behavior Actions',
                    'value' => (string) $totalEventsCount,
                    'subtitle' => 'Scroll, click, search, and navigation triggers',
                    'badge' => 'Behavior',
                ],
                [
                    'id' => 'cms-engagement',
                    'title' => 'Avg Depth & Dwell Time',
                    'value' => $avgScrollDepth.'% / '.number_format($avgDurationMs / 1000, 1).'s',
                    'subtitle' => 'Average scroll depth and active reading duration',
                    'badge' => 'Engagement',
                ],
                [
                    'id' => 'cms-realtime',
                    'title' => 'Realtime Window (15m)',
                    'value' => (string) ($recent15mVisits + $recent15mEvents),
                    'subtitle' => $blockedCount.' blocked requests flagged in filter window',
                    'badge' => 'Realtime',
                ],
            ],
            'allReports' => $allReports,
            'pagesReports' => $pagesReports,
            'availableSlugs' => $availableSlugs,
            'generatedAt' => now()->toISOString(),
        ];
    }

    public function buildSystemReportsPayload(array $filters = []): array
    {
        $fromDate = $this->parseDateFilter($filters['from_date'] ?? null, startOfDay: true);
        $toDate = $this->parseDateFilter($filters['to_date'] ?? null, startOfDay: false);

        $errorQuery = SystemErrorLog::query()->with('user:id,name,email');
        $authQuery = UserAuthLog::query()->with('user:id,name,email');
        $activityQuery = ActivityLog::query()->with('causer:id,name,email');
        $securityVisitsQuery = PublicVisitLog::query()
            ->where(function ($q): void {
                $q->where('is_blocked', true)
                    ->orWhere('is_bot', true)
                    ->orWhere('risk_score', '>', 0);
            });

        if ($fromDate !== null) {
            $errorQuery->where('occurred_at', '>=', $fromDate);
            $authQuery->where('occurred_at', '>=', $fromDate);
            $activityQuery->where('created_at', '>=', $fromDate);
            $securityVisitsQuery->where('visited_at', '>=', $fromDate);
        }

        if ($toDate !== null) {
            $errorQuery->where('occurred_at', '<=', $toDate);
            $authQuery->where('occurred_at', '<=', $toDate);
            $activityQuery->where('created_at', '<=', $toDate);
            $securityVisitsQuery->where('visited_at', '<=', $toDate);
        }

        $storedErrors = $errorQuery->orderByDesc('occurred_at')->orderByDesc('id')->limit(200)->get();
        $telescopeLogs = $this->readTelescopeLogs();
        $laravelFileLogs = $this->readLaravelLogTail();

        $unifiedLogs = $storedErrors->map(fn (SystemErrorLog $log): array => [
            'id' => 'sys-'.$log->id,
            'source' => $log->source,
            'level' => $log->level,
            'category' => $log->category,
            'message' => $log->message,
            'url' => $log->url ?? '-',
            'route_name' => $log->route_name ?? '-',
            'stack_trace' => $log->stack_trace ?? '',
            'user_name' => $log->user?->name ?? 'Guest / System',
            'ip_address' => $log->ip_address ?? '-',
            'user_agent' => $log->user_agent ?? '-',
            'context' => $log->context ?? [],
            'occurred_at' => $log->occurred_at?->toISOString(),
        ])
            ->concat($telescopeLogs)
            ->concat($laravelFileLogs)
            ->sortByDesc('occurred_at')
            ->values()
            ->take(250)
            ->all();

        $blockedIps = BlockedIp::query()->orderByDesc('last_seen_at')->orderByDesc('id')->limit(100)->get();
        $securityVisits = $securityVisitsQuery->orderByDesc('visited_at')->orderByDesc('id')->limit(150)->get();
        $securityActivities = (clone $activityQuery)->where('log_name', 'security')->orderByDesc('id')->limit(100)->get();

        $securityLogs = $this->mergeSecurityLogs($securityVisits, $blockedIps, $securityActivities);

        $authLogs = $authQuery->orderByDesc('occurred_at')->orderByDesc('id')->limit(200)->get();
        $generalActivities = (clone $activityQuery)->where('log_name', '!=', 'security')->orderByDesc('id')->limit(150)->get();
        $userActionsLogs = $this->mergeUserActionLogs($authLogs, $generalActivities);

        $userDirectory = $this->buildUserDirectory();

        $backendCount = collect($unifiedLogs)->whereIn('source', ['backend', 'telescope', 'laravel_log'])->count();
        $frontendCount = collect($unifiedLogs)->where('source', 'frontend')->count();
        $securityCount = count($securityLogs);
        $authEventsCount = count($userActionsLogs);

        return [
            'kpis' => [
                [
                    'id' => 'sys-backend',
                    'title' => 'Backend & Exception Logs',
                    'value' => (string) $backendCount,
                    'subtitle' => 'Server exceptions, Telescope traces & Laravel logs',
                    'badge' => 'Backend',
                ],
                [
                    'id' => 'sys-frontend',
                    'title' => 'Frontend Runtime Logs',
                    'value' => (string) $frontendCount,
                    'subtitle' => 'Captured client JS, Vue & network runtime errors',
                    'badge' => 'Frontend',
                ],
                [
                    'id' => 'sys-security',
                    'title' => 'Security & Blocked Traffic',
                    'value' => (string) $securityCount,
                    'subtitle' => $blockedIps->count().' blocked IPs & suspicious request alerts',
                    'badge' => 'Security',
                ],
                [
                    'id' => 'sys-auth',
                    'title' => 'User Auth & Activity',
                    'value' => (string) $authEventsCount,
                    'subtitle' => $userDirectory->count().' registered accounts monitored',
                    'badge' => 'Auth Audit',
                ],
            ],
            'logs' => $unifiedLogs,
            'securityLogs' => $securityLogs,
            'securityChart' => $this->buildSecurityChart($securityVisits, $blockedIps),
            'userDirectory' => $userDirectory->values()->all(),
            'userActionsLogs' => $userActionsLogs,
            'generatedAt' => now()->toISOString(),
        ];
    }

    public function buildTrackingRecordsPayload(array $filters = []): array
    {
        $fromDate = $this->parseDateFilter($filters['from_date'] ?? null, startOfDay: true);
        $toDate = $this->parseDateFilter($filters['to_date'] ?? null, startOfDay: false);

        $visitsQuery = PublicVisitLog::query()->with('user:id,name,email');
        $eventsQuery = PublicPageEvent::query()->with('user:id,name,email');

        if ($fromDate !== null) {
            $visitsQuery->where('visited_at', '>=', $fromDate);
            $eventsQuery->where('created_at', '>=', $fromDate);
        }

        if ($toDate !== null) {
            $visitsQuery->where('visited_at', '<=', $toDate);
            $eventsQuery->where('created_at', '<=', $toDate);
        }

        $visits = $visitsQuery->orderByDesc('visited_at')->orderByDesc('id')->limit(500)->get();
        $events = $eventsQuery->orderByDesc('occurred_at')->orderByDesc('id')->limit(500)->get();

        $continentFilter = is_string($filters['continent'] ?? null) && $filters['continent'] !== '' && $filters['continent'] !== 'global'
            ? $filters['continent']
            : null;
        $countryFilter = is_string($filters['country'] ?? null) && $filters['country'] !== '' && $filters['country'] !== 'all'
            ? $filters['country']
            : null;
        $regionFilter = is_string($filters['region'] ?? null) && $filters['region'] !== '' && $filters['region'] !== 'all'
            ? $filters['region']
            : null;
        $cityFilter = is_string($filters['city'] ?? null) && $filters['city'] !== '' && $filters['city'] !== 'all'
            ? $filters['city']
            : null;
        $districtFilter = is_string($filters['district'] ?? null) && $filters['district'] !== '' && $filters['district'] !== 'all'
            ? $filters['district']
            : null;
        $villageFilter = is_string($filters['village'] ?? null) && $filters['village'] !== '' && $filters['village'] !== 'all'
            ? $filters['village']
            : null;
        $geoSourceFilter = is_string($filters['geo_source'] ?? null) && $filters['geo_source'] !== '' && $filters['geo_source'] !== 'all'
            ? $filters['geo_source']
            : null;

        $timeline = collect($this->mergeVisitorTimeline($visits, $events))
            ->filter(function (array $row) use ($continentFilter, $countryFilter, $regionFilter, $cityFilter, $districtFilter, $villageFilter, $geoSourceFilter): bool {
                if ($continentFilter !== null && strcasecmp((string) ($row['continent'] ?? ''), $continentFilter) !== 0) {
                    return false;
                }
                if ($countryFilter !== null && strcasecmp((string) ($row['country_name'] ?? ''), $countryFilter) !== 0) {
                    return false;
                }
                if ($regionFilter !== null && strcasecmp((string) ($row['region_name'] ?? ''), $regionFilter) !== 0) {
                    return false;
                }
                if ($cityFilter !== null && strcasecmp((string) ($row['city'] ?? ''), $cityFilter) !== 0) {
                    return false;
                }
                if ($districtFilter !== null && strcasecmp((string) ($row['district'] ?? ''), $districtFilter) !== 0) {
                    return false;
                }
                if ($villageFilter !== null && strcasecmp((string) ($row['village'] ?? ''), $villageFilter) !== 0) {
                    return false;
                }
                if ($geoSourceFilter !== null && (string) ($row['geo_source'] ?? '') !== $geoSourceFilter) {
                    return false;
                }

                return true;
            })
            ->values();

        $mappable = $timeline->filter(
            fn (array $row): bool => $row['latitude'] !== null && $row['longitude'] !== null,
        );

        $groupedPoints = $mappable
            ->groupBy(fn (array $row): string => ($row['country_code'] ?: 'XX').'|'.($row['city'] ?: 'Unknown').'|'.($row['district'] ?: '-'))
            ->map(function (Collection $items, string $key): array {
                $first = $items->first();
                $visitors = $items
                    ->groupBy(fn (array $row): string => $row['visitor_key'])
                    ->map(function (Collection $visitorRows, string $visitorKey): array {
                        $lead = $visitorRows->first();

                        return [
                            'visitor_key' => $visitorKey,
                            'user_type' => $lead['user_type'] ?? 'guest',
                            'user_name' => $lead['user_name'],
                            'user_email' => $lead['user_email'],
                            'ip_masked' => $lead['ip_masked'],
                            'ip_hash' => $lead['ip_hash'],
                            'device_type' => $lead['device_type'],
                            'browser' => $lead['browser'],
                            'os' => $lead['os'],
                            'language' => $lead['language'],
                            'screen_resolution' => $lead['screen_resolution'],
                            'timezone' => $lead['timezone'],
                            'continent' => $lead['continent'] ?? 'Asia',
                            'country_code' => $lead['country_code'],
                            'country_name' => $lead['country_name'],
                            'region_name' => $lead['region_name'],
                            'city' => $lead['city'],
                            'district' => $lead['district'] ?? '-',
                            'village' => $lead['village'] ?? '-',
                            'latitude' => $lead['latitude'],
                            'longitude' => $lead['longitude'],
                            'geo_source' => $lead['geo_source'] ?? 'ip_fallback',
                            'visits_count' => $visitorRows->where('record_type', 'visit')->count(),
                            'actions_count' => $visitorRows->where('record_type', 'action')->count(),
                            'last_seen_at' => $visitorRows->max('occurred_at'),
                            'pages_visited' => $visitorRows->pluck('slug')->filter()->unique()->values()->all(),
                            'timeline' => $visitorRows->take(25)->values()->all(),
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'id' => md5($key),
                    'continent' => $first['continent'] ?? 'Asia',
                    'country_code' => $first['country_code'] ?? 'XX',
                    'country_name' => $first['country_name'] ?? 'Unknown',
                    'region_name' => $first['region_name'] ?? '-',
                    'city' => $first['city'] ?? 'Unknown',
                    'district' => $first['district'] ?? '-',
                    'village' => $first['village'] ?? '-',
                    'latitude' => (float) $first['latitude'],
                    'longitude' => (float) $first['longitude'],
                    'geo_source' => $first['geo_source'] ?? 'ip_fallback',
                    'timezone' => $first['timezone'] ?? '-',
                    'total_records' => $items->count(),
                    'visits_count' => $items->where('record_type', 'visit')->count(),
                    'actions_count' => $items->where('record_type', 'action')->count(),
                    'unique_visitors' => count($visitors),
                    'blocked_count' => $items->where('is_blocked', true)->count(),
                    'last_seen_at' => $items->max('occurred_at'),
                    'languages' => $items->pluck('language')->filter()->unique()->values()->all(),
                    'devices' => $items->pluck('device_type')->filter()->unique()->values()->all(),
                    'user_types' => $items->pluck('user_type')->filter()->unique()->values()->all(),
                    'visitors' => $visitors,
                ];
            })
            ->sortByDesc('total_records')
            ->values();

        $countryBreakdown = $timeline
            ->groupBy(fn (array $row): string => ($row['country_code'] ?: 'XX').'|'.($row['country_name'] ?: 'Unknown'))
            ->map(function (Collection $items): array {
                $first = $items->first();

                return [
                    'id' => 'country-'.($first['country_code'] ?: 'XX'),
                    'country_code' => $first['country_code'] ?? 'XX',
                    'country_name' => $first['country_name'] ?? 'Unknown',
                    'continent' => $first['continent'] ?? 'Asia',
                    'unique_visitors' => $items->pluck('visitor_key')->filter()->unique()->count(),
                    'visits_count' => $items->where('record_type', 'visit')->count(),
                    'actions_count' => $items->where('record_type', 'action')->count(),
                    'total_records' => $items->count(),
                    'registered_count' => $items->where('user_type', 'registered')->count(),
                    'guest_count' => $items->where('user_type', 'guest')->count(),
                    'last_seen_at' => $items->max('occurred_at'),
                ];
            })
            ->sortByDesc('total_records')
            ->values();

        $osBreakdown = $timeline
            ->groupBy(fn (array $row): string => $row['os'] ?: 'Unknown')
            ->map(function (Collection $items, string $osName): array {
                return [
                    'id' => 'os-'.md5($osName),
                    'os' => $osName,
                    'unique_visitors' => $items->pluck('visitor_key')->filter()->unique()->count(),
                    'visits_count' => $items->where('record_type', 'visit')->count(),
                    'actions_count' => $items->where('record_type', 'action')->count(),
                    'total_records' => $items->count(),
                    'top_browser' => (string) ($items->pluck('browser')->filter()->countBy()->sortDesc()->keys()->first() ?? 'Unknown'),
                    'top_device' => (string) ($items->pluck('device_type')->filter()->countBy()->sortDesc()->keys()->first() ?? 'desktop'),
                    'last_seen_at' => $items->max('occurred_at'),
                ];
            })
            ->sortByDesc('total_records')
            ->values();

        $timeBreakdown = $timeline
            ->groupBy(function (array $row): string {
                $dt = $this->parseDateFilter($row['occurred_at'] ?? null, false);
                $datePart = $dt?->format('Y-m-d') ?? 'Unknown';
                $hourPart = $dt?->format('H:00') ?? '00:00';
                $userType = (string) ($row['user_type'] ?? 'guest');

                return $datePart.'|'.$hourPart.'|'.$userType;
            })
            ->map(function (Collection $items, string $bucketKey): array {
                [$datePart, $hourPart, $userType] = array_pad(explode('|', $bucketKey), 3, '-');

                return [
                    'id' => 'time-'.md5($bucketKey),
                    'date' => $datePart,
                    'time_slot' => $hourPart,
                    'user_type' => $userType,
                    'unique_visitors' => $items->pluck('visitor_key')->filter()->unique()->count(),
                    'visits_count' => $items->where('record_type', 'visit')->count(),
                    'actions_count' => $items->where('record_type', 'action')->count(),
                    'total_records' => $items->count(),
                    'top_page' => (string) ($items->pluck('slug')->filter()->countBy()->sortDesc()->keys()->first() ?? 'home'),
                    'last_seen_at' => $items->max('occurred_at'),
                ];
            })
            ->sortByDesc('last_seen_at')
            ->values();

        $countryChartSeries = $this->mapChartSeries(
            $countryBreakdown->take(8)->mapWithKeys(fn (array $row): array => [$row['country_name'] => (int) $row['total_records']]),
        );
        $osChartSeries = $this->mapChartSeries(
            $osBreakdown->take(8)->mapWithKeys(fn (array $row): array => [$row['os'] => (int) $row['total_records']]),
        );
        $timeChartSeries = $this->mapChartSeries(
            $timeBreakdown
                ->groupBy(fn (array $row): string => $row['date'].' '.$row['time_slot'])
                ->map(fn (Collection $group): int => (int) $group->sum('total_records'))
                ->sortKeys()
                ->take(12),
        );

        $topPoint = $groupedPoints->first();
        $countriesCount = $groupedPoints->pluck('country_code')->filter()->unique()->count();

        return [
            'kpis' => [
                [
                    'id' => 'track-countries',
                    'title' => 'Tracked Countries',
                    'value' => (string) $countriesCount,
                    'subtitle' => 'Distinct country origins captured in telemetry',
                    'badge' => 'Geo Coverage',
                ],
                [
                    'id' => 'track-points',
                    'title' => 'Map Geo Pins',
                    'value' => (string) $groupedPoints->count(),
                    'subtitle' => 'Interactive city clusters plotted on world map',
                    'badge' => 'Coordinates',
                ],
                [
                    'id' => 'track-visitors',
                    'title' => 'Mapped Visitors',
                    'value' => (string) $groupedPoints->sum('unique_visitors'),
                    'subtitle' => 'Unique fingerprints with resolved location data',
                    'badge' => 'Sessions',
                ],
                [
                    'id' => 'track-top',
                    'title' => 'Top Active Location',
                    'value' => $topPoint ? ($topPoint['city'].', '.$topPoint['country_code']) : '-',
                    'subtitle' => $topPoint ? ($topPoint['total_records'].' recorded interactions') : 'Awaiting visitor telemetry',
                    'badge' => 'Hotspot',
                ],
            ],
            'mapPoints' => $groupedPoints->all(),
            'records' => $timeline->values()->all(),
            'countryBreakdown' => $countryBreakdown->all(),
            'osBreakdown' => $osBreakdown->all(),
            'timeBreakdown' => $timeBreakdown->all(),
            'countryChart' => [
                'title' => 'Visitors by Country',
                'description' => 'Visitor distribution and activity counts per country',
                'unit' => 'records',
                'tooltipText' => 'Aggregated from visit and telemetry records by resolved country',
                'hasData' => count($countryChartSeries) > 0,
                'series' => $countryChartSeries,
            ],
            'osChart' => [
                'title' => 'Operating Systems Breakdown',
                'description' => 'Platform and OS distribution across active visitors',
                'unit' => 'records',
                'tooltipText' => 'Parsed user-agent operating system distribution',
                'hasData' => count($osChartSeries) > 0,
                'series' => $osChartSeries,
            ],
            'timeChart' => [
                'title' => 'Visits Over Time',
                'description' => 'Chronological tracking volume grouped by date and hour',
                'unit' => 'records',
                'tooltipText' => 'Combined visits and actions bucketed by date and hour',
                'hasData' => count($timeChartSeries) > 0,
                'series' => $timeChartSeries,
            ],
            'generatedAt' => now()->toISOString(),
        ];
    }

    public function recordFrontendError(array $payload, Request $request): SystemErrorLog
    {
        return SystemErrorLog::query()->create([
            'source' => 'frontend',
            'level' => $payload['level'] ?? 'error',
            'category' => $payload['category'] ?? 'js_error',
            'message' => Str::limit((string) $payload['message'], 2000, ''),
            'url' => isset($payload['url']) ? Str::limit((string) $payload['url'], 512, '') : $request->headers->get('referer'),
            'route_name' => $payload['route_name'] ?? null,
            'stack_trace' => $payload['stack_trace'] ?? null,
            'user_id' => $request->user()?->id,
            'ip_address' => IpFingerprintHelper::resolveIp($request),
            'user_agent' => IpFingerprintHelper::userAgentSignature($request) ?: null,
            'context' => $payload['context'] ?? null,
            'occurred_at' => now(),
        ]);
    }

    private function mergeVisitorTimeline(Collection $visits, Collection $events): array
    {
        $visitRows = $visits->map(function (PublicVisitLog $visit): array {
            $fallbackGeo = $this->resolveFallbackLocation($visit->language, $visit->timezone);
            $countryCode = $visit->country_code ?: $fallbackGeo['country_code'];
            $countryName = $visit->country_name ?: $fallbackGeo['country_name'];
            $city = $visit->city ?: $fallbackGeo['city'];
            $latitude = $visit->latitude ?? $fallbackGeo['latitude'];
            $longitude = $visit->longitude ?? $fallbackGeo['longitude'];
            $parsedUa = $visit->browser && $visit->os
                ? ['device_type' => $visit->device_type ?: 'desktop', 'browser' => $visit->browser, 'os' => $visit->os]
                : $this->visitorEnrichmentService->parseUserAgent((string) ($visit->user_agent ?? ''));

            return [
                'id' => 'visit-'.$visit->id,
                'raw_id' => $visit->id,
                'record_type' => 'visit',
                'visitor_key' => $visit->session_id ?: ($visit->ip_hash ?: 'visit-'.$visit->id),
                'slug' => $visit->resolved_slug ?: $visit->page_slug,
                'requested_slug' => $visit->page_slug,
                'action_name' => $visit->action_name ?: ($visit->is_blocked ? 'blocked_request' : 'page_view'),
                'action_detail' => $visit->is_blocked
                    ? ('Blocked: '.($visit->block_reason ?: 'policy'))
                    : ('HTTP '.$visit->status_code.' · /'.ltrim((string) $visit->resolved_slug, '/')),
                'scroll_depth' => null,
                'target_label' => null,
                'search_query' => null,
                'from_slug' => null,
                'to_slug' => null,
                'duration_ms' => (int) ($visit->duration_ms ?? 0),
                'device_type' => $parsedUa['device_type'],
                'browser' => $parsedUa['browser'],
                'os' => $parsedUa['os'],
                'language' => Str::lower((string) ($visit->language ?: 'en')),
                'continent' => $visit->continent ?: $this->visitorEnrichmentService->resolveContinent($countryCode, $visit->timezone),
                'country_code' => $countryCode,
                'country_name' => $countryName,
                'region_name' => $visit->region_name ?: $fallbackGeo['region_name'],
                'city' => $city,
                'district' => $visit->district ?: '-',
                'village' => $visit->village ?: '-',
                'location_label' => trim($city.', '.$countryName, ', '),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'accuracy_meters' => $visit->accuracy_meters,
                'geo_source' => $visit->geo_source ?: 'ip_fallback',
                'geo_permission' => $visit->geo_permission ?: 'prompt',
                'timezone' => $visit->timezone ?: '-',
                'screen_resolution' => $visit->screen_resolution ?: '-',
                'ip_masked' => $this->maskIp($visit->ip_address),
                'ip_hash' => $visit->ip_hash,
                'user_id' => $visit->user_id,
                'user_type' => $visit->is_bot ? 'bot' : ($visit->user_id !== null ? 'registered' : 'guest'),
                'user_name' => $visit->user?->name ?? 'Anonymous Visitor',
                'user_email' => $visit->user?->email ?? null,
                'user_agent' => $visit->user_agent ?? '-',
                'referer' => $visit->referer ?? '-',
                'status_code' => (int) $visit->status_code,
                'risk_score' => (int) $visit->risk_score,
                'is_bot' => (bool) $visit->is_bot,
                'is_blocked' => (bool) $visit->is_blocked,
                'block_reason' => $visit->block_reason,
                'occurred_at' => ($visit->visited_at ?? $visit->created_at)?->toISOString(),
            ];
        });

        $eventRows = $events->map(function (PublicPageEvent $event): array {
            $fallbackGeo = $this->resolveFallbackLocation($event->locale, $event->timezone);
            $countryCode = $event->country_code ?: $fallbackGeo['country_code'];
            $countryName = $event->country_name ?: $fallbackGeo['country_name'];
            $city = $event->city ?: $fallbackGeo['city'];
            $latitude = $event->latitude ?? $fallbackGeo['latitude'];
            $longitude = $event->longitude ?? $fallbackGeo['longitude'];
            $parsedUa = $event->browser && $event->os
                ? ['device_type' => $event->device_type ?: 'desktop', 'browser' => $event->browser, 'os' => $event->os]
                : $this->visitorEnrichmentService->parseUserAgent((string) ($event->user_agent ?? ''));

            $detail = match ($event->event_type) {
                'page_view' => 'Page view /'.ltrim((string) $event->slug, '/'),
                'user_activity' => 'Active on /'.ltrim((string) $event->slug, '/'),
                'auth_login' => 'User signed in ('.($event->target_label ?: 'account').')',
                'auth_register' => 'User registered ('.($event->target_label ?: 'account').')',
                'idle_flush' => 'Idle batch upload',
                'tab_hidden' => 'Tab hidden / session backgrounded',
                'scroll' => 'Scroll depth '.($event->scroll_depth ?? 0).'%',
                'click' => 'Clicked '.($event->target_label ?: 'element'),
                'search' => 'Searched "'.($event->search_query ?: '').'"',
                'navigation' => ($event->from_slug ?: '/').' -> '.($event->to_slug ?: '/'),
                'refresh' => 'Page refresh ('.($event->target_label ?: 'reload').')',
                'inspect_element' => 'Inspect Element ('.($event->target_label ?: 'devtools').')',
                'console_input' => 'Console Input: '.($event->target_label ?: 'command'),
                'location_granted' => 'Live GPS allowed (±'.($event->accuracy_meters ?? 0).'m)',
                'location_denied' => 'Live GPS permission denied ('.($event->target_label ?: 'fallback').')',
                default => $event->event_type,
            };

            return [
                'id' => 'event-'.$event->id,
                'raw_id' => $event->id,
                'record_type' => 'action',
                'visitor_key' => $event->session_id ?: ($event->ip_hash ?: 'event-'.$event->id),
                'slug' => $event->slug,
                'requested_slug' => $event->slug,
                'action_name' => $event->event_type,
                'action_detail' => $detail,
                'scroll_depth' => $event->scroll_depth,
                'target_label' => $event->target_label,
                'search_query' => $event->search_query,
                'from_slug' => $event->from_slug,
                'to_slug' => $event->to_slug,
                'duration_ms' => (int) $event->duration_ms,
                'device_type' => $parsedUa['device_type'],
                'browser' => $parsedUa['browser'],
                'os' => $parsedUa['os'],
                'language' => Str::lower((string) ($event->locale ?: 'en')),
                'continent' => $event->continent ?: $this->visitorEnrichmentService->resolveContinent($countryCode, $event->timezone),
                'country_code' => $countryCode,
                'country_name' => $countryName,
                'region_name' => $event->region_name ?: $fallbackGeo['region_name'],
                'city' => $city,
                'district' => $event->district ?: '-',
                'village' => $event->village ?: '-',
                'location_label' => trim($city.', '.$countryName, ', '),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'accuracy_meters' => $event->accuracy_meters,
                'geo_source' => $event->geo_source ?: 'ip_fallback',
                'geo_permission' => $event->geo_permission ?: 'prompt',
                'timezone' => $event->timezone ?: '-',
                'screen_resolution' => $event->screen_resolution ?: '-',
                'ip_masked' => $this->maskIp($event->ip_address),
                'ip_hash' => $event->ip_hash ?: '-',
                'user_id' => $event->user_id,
                'user_type' => $event->user_id !== null ? 'registered' : 'guest',
                'user_name' => $event->user?->name ?? 'Anonymous Visitor',
                'user_email' => $event->user?->email ?? null,
                'user_agent' => $event->user_agent ?? '-',
                'referer' => '-',
                'status_code' => 200,
                'risk_score' => 0,
                'is_bot' => false,
                'is_blocked' => false,
                'block_reason' => null,
                'occurred_at' => ($event->occurred_at ?? $event->created_at)?->toISOString(),
            ];
        });

        return $visitRows
            ->concat($eventRows)
            ->sortByDesc('occurred_at')
            ->values()
            ->all();
    }

    private function groupTimelineByIp(Collection $timeline): array
    {
        return $timeline
            ->groupBy(function (array $row): string {
                if (is_string($row['ip_hash'] ?? null) && $row['ip_hash'] !== '' && $row['ip_hash'] !== '-') {
                    return $row['ip_hash'];
                }

                if (is_string($row['ip_masked'] ?? null) && $row['ip_masked'] !== '' && $row['ip_masked'] !== '-') {
                    return $row['ip_masked'];
                }

                return (string) ($row['visitor_key'] ?? $row['id']);
            })
            ->map(function (Collection $items, string $ipKey): array {
                $sorted = $items->sortByDesc('occurred_at')->values();
                $latest = $sorted->first();
                $oldest = $sorted->last();

                $identifiedUser = $sorted->first(
                    fn (array $item): bool => is_string($item['user_email'] ?? null) && $item['user_email'] !== '',
                ) ?? $sorted->first(
                    fn (array $item): bool => ($item['user_name'] ?? 'Anonymous Visitor') !== 'Anonymous Visitor',
                );

                $gpsRecord = $sorted
                    ->filter(
                        fn (array $item): bool => ($item['geo_source'] ?? '') === 'browser_gps' && $item['latitude'] !== null && $item['longitude'] !== null,
                    )
                    ->sortBy(fn (array $item): int => $item['accuracy_meters'] ?? PHP_INT_MAX)
                    ->first();
                $geoSourceRecord = $gpsRecord ?? $latest;

                $pagesVisited = $sorted->pluck('slug')->filter()->unique()->values()->all();
                $actionsSummary = $sorted->pluck('action_name')->filter()->unique()->values()->all();
                $languages = $sorted->pluck('language')->filter()->unique()->values()->all();
                $visitsCount = $sorted->where('record_type', 'visit')->count();
                $actionsCount = $sorted->where('record_type', 'action')->count();
                $totalDurationMs = (int) $sorted->sum('duration_ms');
                $maxRiskScore = (int) ($sorted->max('risk_score') ?? 0);
                $hasBlocked = $sorted->contains(fn (array $item): bool => (bool) ($item['is_blocked'] ?? false));

                return [
                    'id' => 'ip-'.md5($ipKey),
                    'ip_key' => $ipKey,
                    'ip_masked' => $latest['ip_masked'] ?? '-',
                    'ip_hash' => $latest['ip_hash'] ?? $ipKey,
                    'user_type' => $identifiedUser ? ($identifiedUser['user_type'] ?? 'registered') : ($latest['user_type'] ?? 'guest'),
                    'user_name' => $identifiedUser['user_name'] ?? ($latest['user_name'] ?? 'Anonymous Visitor'),
                    'user_email' => $identifiedUser['user_email'] ?? ($latest['user_email'] ?? null),
                    'slug' => $latest['slug'] ?? '',
                    'requested_slug' => $latest['requested_slug'] ?? '',
                    'pages_visited' => $pagesVisited,
                    'action_name' => $latest['action_name'] ?? 'page_view',
                    'action_detail' => $latest['action_detail'] ?? '',
                    'actions_summary' => $actionsSummary,
                    'total_records' => $sorted->count(),
                    'visits_count' => $visitsCount,
                    'actions_count' => $actionsCount,
                    'duration_ms' => $totalDurationMs,
                    'device_type' => $latest['device_type'] ?? 'desktop',
                    'browser' => $latest['browser'] ?? 'Unknown',
                    'os' => $latest['os'] ?? 'Unknown',
                    'screen_resolution' => $latest['screen_resolution'] ?? '-',
                    'language' => $latest['language'] ?? 'en',
                    'languages' => $languages,
                    'continent' => $geoSourceRecord['continent'] ?? 'Asia',
                    'country_code' => $geoSourceRecord['country_code'] ?? 'US',
                    'country_name' => $geoSourceRecord['country_name'] ?? 'Unknown',
                    'region_name' => $geoSourceRecord['region_name'] ?? '-',
                    'city' => $geoSourceRecord['city'] ?? 'Unknown',
                    'district' => $geoSourceRecord['district'] ?? '-',
                    'village' => $geoSourceRecord['village'] ?? '-',
                    'location_label' => $geoSourceRecord['location_label'] ?? '-',
                    'latitude' => $geoSourceRecord['latitude'] ?? null,
                    'longitude' => $geoSourceRecord['longitude'] ?? null,
                    'accuracy_meters' => $geoSourceRecord['accuracy_meters'] ?? null,
                    'geo_source' => $geoSourceRecord['geo_source'] ?? 'ip_fallback',
                    'geo_permission' => $geoSourceRecord['geo_permission'] ?? 'prompt',
                    'timezone' => $geoSourceRecord['timezone'] ?? '-',
                    'user_agent' => $latest['user_agent'] ?? '-',
                    'referer' => $latest['referer'] ?? '-',
                    'status_code' => (int) ($latest['status_code'] ?? 200),
                    'risk_score' => $maxRiskScore,
                    'is_bot' => $sorted->contains(fn (array $item): bool => (bool) ($item['is_bot'] ?? false)),
                    'is_blocked' => $hasBlocked,
                    'first_seen_at' => $oldest['occurred_at'] ?? null,
                    'occurred_at' => $latest['occurred_at'] ?? null,
                    'actions' => $sorted->all(),
                ];
            })
            ->sortByDesc('occurred_at')
            ->values()
            ->all();
    }

    private function buildPagesReports(?CarbonInterface $fromDate, ?CarbonInterface $toDate, ?string $slugFilter): array
    {
        $pagesQuery = PublicPage::withTrashed()->with('sections')->ordered();
        if ($slugFilter !== null) {
            $pagesQuery->where('slug', $slugFilter);
        }
        $pages = $pagesQuery->get();

        $visitStatsQuery = PublicVisitLog::query()
            ->selectRaw('resolved_slug, count(*) as total_visits, count(distinct ip_hash) as unique_visitors, max(visited_at) as last_visited_at')
            ->whereNotNull('resolved_slug')
            ->groupBy('resolved_slug');

        $eventStatsQuery = PublicPageEvent::query()
            ->selectRaw('slug, count(*) as events_count, avg(duration_ms) as avg_duration_ms, avg(scroll_depth) as avg_scroll_depth')
            ->groupBy('slug');

        if ($fromDate !== null) {
            $visitStatsQuery->where('visited_at', '>=', $fromDate);
            $eventStatsQuery->where('created_at', '>=', $fromDate);
        }

        if ($toDate !== null) {
            $visitStatsQuery->where('visited_at', '<=', $toDate);
            $eventStatsQuery->where('created_at', '<=', $toDate);
        }

        $visitStats = $visitStatsQuery->get()->keyBy('resolved_slug');
        $eventStats = $eventStatsQuery->get()->keyBy('slug');

        $topDeviceBySlug = PublicVisitLog::query()
            ->selectRaw('resolved_slug, device_type, count(*) as total')
            ->whereNotNull('resolved_slug')
            ->groupBy('resolved_slug', 'device_type')
            ->orderByDesc('total')
            ->get()
            ->groupBy('resolved_slug')
            ->map(fn (Collection $items): string => (string) ($items->first()?->device_type ?? 'desktop'));

        $topLangBySlug = PublicVisitLog::query()
            ->selectRaw('resolved_slug, language, count(*) as total')
            ->whereNotNull('resolved_slug')
            ->whereNotNull('language')
            ->groupBy('resolved_slug', 'language')
            ->orderByDesc('total')
            ->get()
            ->groupBy('resolved_slug')
            ->map(fn (Collection $items): string => (string) ($items->first()?->language ?? 'en'));

        return $pages->map(function (PublicPage $page) use ($visitStats, $eventStats, $topDeviceBySlug, $topLangBySlug): array {
            $v = $visitStats->get($page->slug);
            $e = $eventStats->get($page->slug);
            $status = $page->trashed() ? 'deleted' : ($page->status ?: ($page->is_published ? 'published' : 'draft'));

            return [
                'id' => $page->id,
                'slug' => $page->slug,
                'title' => $page->title ?: $page->slug,
                'status' => $status,
                'views' => (int) ($v?->getAttribute('total_visits') ?? 0),
                'unique_visitors' => (int) ($v?->getAttribute('unique_visitors') ?? 0),
                'events_count' => (int) ($e?->getAttribute('events_count') ?? 0),
                'avg_duration_ms' => (int) round((float) ($e?->getAttribute('avg_duration_ms') ?? 0)),
                'avg_scroll_depth' => (int) round((float) ($e?->getAttribute('avg_scroll_depth') ?? 0)),
                'sections_count' => $page->sections->count(),
                'top_device' => $topDeviceBySlug->get($page->slug, 'desktop'),
                'top_language' => $topLangBySlug->get($page->slug, 'en'),
                'last_visited_at' => $v?->getAttribute('last_visited_at')
                    ? now()->parse((string) $v->getAttribute('last_visited_at'))->toISOString()
                    : null,
            ];
        })->values()->all();
    }

    private function mergeSecurityLogs(Collection $visits, Collection $blockedIps, Collection $activities): array
    {
        $visitItems = $visits->map(fn (PublicVisitLog $visit): array => [
            'id' => 'sec-visit-'.$visit->id,
            'category' => $visit->is_blocked ? 'blocked_visit' : 'suspicious_visit',
            'severity' => $visit->risk_score >= 80 ? 'critical' : ($visit->risk_score >= 40 ? 'warning' : 'info'),
            'ip_address' => $visit->ip_address ?: '-',
            'reason' => $visit->block_reason ?: ($visit->is_bot ? 'bot_detected' : 'risk_flagged'),
            'target' => '/'.ltrim((string) $visit->page_slug, '/'),
            'risk_score' => (int) $visit->risk_score,
            'status_code' => (int) $visit->status_code,
            'device_type' => $visit->device_type ?: 'unknown',
            'user_agent' => $visit->user_agent ?? '-',
            'details' => [
                'ip_hash' => $visit->ip_hash,
                'country' => $visit->country_name,
                'city' => $visit->city,
                'is_bot' => $visit->is_bot,
                'is_blocked' => $visit->is_blocked,
            ],
            'occurred_at' => ($visit->visited_at ?? $visit->created_at)?->toISOString(),
        ]);

        $ipItems = $blockedIps->map(fn (BlockedIp $blockedIp): array => [
            'id' => 'sec-ban-'.$blockedIp->id,
            'category' => 'ip_ban',
            'severity' => $blockedIp->is_permanent ? 'critical' : 'warning',
            'ip_address' => $blockedIp->ip_address,
            'reason' => $blockedIp->reason,
            'target' => 'Firewall / Ban List',
            'risk_score' => 100,
            'status_code' => 403,
            'device_type' => 'firewall',
            'user_agent' => $blockedIp->user_agent ?? '-',
            'details' => [
                'hit_count' => $blockedIp->hit_count,
                'is_permanent' => $blockedIp->is_permanent,
                'blocked_until' => $blockedIp->blocked_until?->toISOString(),
            ],
            'occurred_at' => ($blockedIp->last_seen_at ?? $blockedIp->created_at)?->toISOString(),
        ]);

        $activityItems = $activities->map(fn (ActivityLog $activity): array => [
            'id' => 'sec-act-'.$activity->id,
            'category' => 'security_audit',
            'severity' => 'warning',
            'ip_address' => (string) ($activity->properties['ip_address'] ?? '-'),
            'reason' => (string) ($activity->properties['reason'] ?? $activity->description),
            'target' => (string) ($activity->properties['path'] ?? 'Security'),
            'risk_score' => (int) ($activity->properties['risk_score'] ?? 50),
            'status_code' => 403,
            'device_type' => 'system',
            'user_agent' => '-',
            'details' => $activity->properties?->toArray() ?? [],
            'occurred_at' => $activity->created_at?->toISOString(),
        ]);

        return $visitItems
            ->concat($ipItems)
            ->concat($activityItems)
            ->sortByDesc('occurred_at')
            ->values()
            ->all();
    }

    private function buildSecurityChart(Collection $visits, Collection $blockedIps): array
    {
        $reasons = $visits
            ->toBase()
            ->map(fn (PublicVisitLog $v): string => $v->block_reason ?: ($v->is_bot ? 'bot_detected' : 'other'))
            ->merge($blockedIps->toBase()->pluck('reason'))
            ->countBy()
            ->sortDesc()
            ->take(5);

        $max = max($reasons->max() ?: 1, 1);
        $tones = ['chart-1', 'chart-2', 'chart-3', 'chart-4', 'chart-5'];
        $series = [];
        $index = 0;

        foreach ($reasons as $label => $count) {
            $series[] = [
                'label' => Str::headline((string) $label),
                'value' => (int) $count,
                'percentage' => (int) round(($count / $max) * 100),
                'tone' => $tones[$index % count($tones)],
            ];
            $index++;
        }

        return [
            'title' => 'Security Threat Breakdown',
            'description' => 'Top blocked reasons and automated threat detections',
            'unit' => 'events',
            'tooltipText' => 'Aggregated from firewall bans and suspicious visit logs',
            'hasData' => count($series) > 0,
            'series' => $series,
        ];
    }

    private function buildUserDirectory(): Collection
    {
        $users = User::query()->with('roles:id,name')->orderBy('id')->get();

        $authStats = UserAuthLog::query()
            ->selectRaw("user_id, max(case when event_type = 'login' then occurred_at end) as last_login_at, sum(case when event_type = 'login' then 1 else 0 end) as login_count, sum(case when event_type = 'failed_login' then 1 else 0 end) as failed_count, count(*) as total_auth_events")
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $activityCounts = ActivityLog::query()
            ->selectRaw('causer_id, count(*) as total')
            ->where('causer_type', User::class)
            ->groupBy('causer_id')
            ->pluck('total', 'causer_id');

        return $users->map(function (User $user) use ($authStats, $activityCounts): array {
            $stats = $authStats->get($user->id);

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->pluck('name')->values()->all(),
                'locale' => $user->locale ?: 'en',
                'is_verified' => $user->email_verified_at !== null,
                'two_factor_enabled' => $user->two_factor_confirmed_at !== null,
                'login_count' => (int) ($stats?->getAttribute('login_count') ?? 0),
                'failed_count' => (int) ($stats?->getAttribute('failed_count') ?? 0),
                'actions_count' => (int) (($stats?->getAttribute('total_auth_events') ?? 0) + ($activityCounts[$user->id] ?? 0)),
                'last_login_at' => $stats?->getAttribute('last_login_at')
                    ? now()->parse((string) $stats->getAttribute('last_login_at'))->toISOString()
                    : null,
                'created_at' => $user->created_at?->toISOString(),
            ];
        });
    }

    private function mergeUserActionLogs(Collection $authLogs, Collection $activities): array
    {
        $authRows = $authLogs->map(fn (UserAuthLog $log): array => [
            'id' => 'auth-'.$log->id,
            'category' => 'authentication',
            'user_id' => $log->user_id,
            'user_name' => $log->user?->name ?? ($log->email ?: 'Unknown'),
            'email' => $log->email ?? ($log->user?->email ?? '-'),
            'event_type' => $log->event_type,
            'status' => $log->status,
            'description' => Str::headline($log->event_type),
            'ip_address' => $log->ip_address ?? '-',
            'device_type' => $log->device_type ?? 'desktop',
            'browser' => $log->browser ?? 'Unknown',
            'os' => $log->os ?? 'Unknown',
            'location' => trim(($log->city ?? '').', '.($log->country_name ?? ''), ', ') ?: '-',
            'metadata' => $log->metadata ?? [],
            'occurred_at' => $log->occurred_at?->toISOString(),
        ]);

        $activityRows = $activities->map(function (ActivityLog $activity): array {
            $causer = $activity->causer;
            $name = $causer instanceof User ? $causer->name : 'System';
            $email = $causer instanceof User ? $causer->email : '-';

            return [
                'id' => 'act-'.$activity->id,
                'category' => $activity->log_name ?: 'activity',
                'user_id' => $activity->causer_id,
                'user_name' => $name,
                'email' => $email,
                'event_type' => $activity->event ?: 'action',
                'status' => 'recorded',
                'description' => $activity->description,
                'ip_address' => (string) ($activity->properties['ip_address'] ?? '-'),
                'device_type' => 'session',
                'browser' => '-',
                'os' => '-',
                'location' => '-',
                'metadata' => [
                    'subject_type' => $activity->subject_type,
                    'subject_id' => $activity->subject_id,
                    'properties' => $activity->properties?->toArray() ?? [],
                ],
                'occurred_at' => $activity->created_at?->toISOString(),
            ];
        });

        return $authRows
            ->concat($activityRows)
            ->sortByDesc('occurred_at')
            ->values()
            ->all();
    }

    private function readTelescopeLogs(): array
    {
        if (! Schema::hasTable('telescope_entries')) {
            return [];
        }

        return DB::table('telescope_entries')
            ->whereIn('type', ['exception', 'log'])
            ->orderByDesc('sequence')
            ->limit(50)
            ->get()
            ->map(function (object $entry): array {
                $content = json_decode((string) $entry->content, true) ?: [];
                $message = (string) ($content['message'] ?? $content['class'] ?? 'Telescope '.$entry->type);
                $level = (string) ($content['level'] ?? ($entry->type === 'exception' ? 'error' : 'info'));

                return [
                    'id' => 'tel-'.$entry->uuid,
                    'source' => 'telescope',
                    'level' => $level,
                    'category' => (string) $entry->type,
                    'message' => Str::limit($message, 240),
                    'url' => (string) ($content['file'] ?? '-'),
                    'route_name' => (string) ($content['class'] ?? '-'),
                    'stack_trace' => is_array($content['trace'] ?? null)
                        ? json_encode(array_slice($content['trace'], 0, 8), JSON_PRETTY_PRINT)
                        : '',
                    'user_name' => 'Laravel Telescope',
                    'ip_address' => '-',
                    'user_agent' => '-',
                    'context' => $content,
                    'occurred_at' => now()->parse((string) $entry->created_at)->toISOString(),
                ];
            })
            ->all();
    }

    private function readLaravelLogTail(): array
    {
        $logFile = storage_path('logs/laravel.log');
        if (! is_file($logFile)) {
            return [];
        }

        $size = filesize($logFile);
        if ($size === false || $size === 0) {
            return [];
        }

        $chunkSize = min($size, 32768);
        $handle = fopen($logFile, 'rb');
        if ($handle === false) {
            return [];
        }

        fseek($handle, -$chunkSize, SEEK_END);
        $raw = (string) fread($handle, $chunkSize);
        fclose($handle);

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $parsed = [];

        foreach (array_reverse($lines) as $index => $line) {
            if (! preg_match('/^\[(\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}:\d{2}[^\]]*)\]\s+([a-zA-Z0-9_-]+)\.([A-Z]+):\s+(.*)$/', $line, $matches)) {
                continue;
            }

            $parsed[] = [
                'id' => 'laravel-log-'.md5($line.$index),
                'source' => 'laravel_log',
                'level' => Str::lower($matches[3]),
                'category' => $matches[2],
                'message' => Str::limit($matches[4], 260),
                'url' => 'storage/logs/laravel.log',
                'route_name' => '-',
                'stack_trace' => $matches[4],
                'user_name' => 'Laravel Log',
                'ip_address' => '-',
                'user_agent' => '-',
                'context' => ['env' => $matches[2]],
                'occurred_at' => $matches[1],
            ];

            if (count($parsed) >= 35) {
                break;
            }
        }

        return $parsed;
    }

    private function resolveFallbackLocation(?string $language, ?string $timezone): array
    {
        if ($timezone === 'Asia/Jakarta') {
            return ['country_code' => 'ID', 'country_name' => 'Indonesia', 'region_name' => 'Jakarta', 'city' => 'Jakarta', 'latitude' => -6.2088, 'longitude' => 106.8456];
        }

        return match (Str::lower((string) $language)) {
            'id' => ['country_code' => 'ID', 'country_name' => 'Indonesia', 'region_name' => 'Jakarta', 'city' => 'Jakarta', 'latitude' => -6.2088, 'longitude' => 106.8456],
            'ja' => ['country_code' => 'JP', 'country_name' => 'Japan', 'region_name' => 'Tokyo', 'city' => 'Tokyo', 'latitude' => 35.6762, 'longitude' => 139.6503],
            'fr' => ['country_code' => 'FR', 'country_name' => 'France', 'region_name' => 'Ile-de-France', 'city' => 'Paris', 'latitude' => 48.8566, 'longitude' => 2.3522],
            default => ['country_code' => 'US', 'country_name' => 'United States', 'region_name' => 'New York', 'city' => 'New York', 'latitude' => 40.7128, 'longitude' => -74.0060],
        };
    }

    private function maskIp(?string $ip): string
    {
        if ($ip === null || $ip === '') {
            return '-';
        }

        if (str_contains($ip, '.')) {
            $parts = explode('.', $ip);
            if (count($parts) === 4) {
                return $parts[0].'.'.$parts[1].'.'.$parts[2].'.xxx';
            }
        }

        return Str::limit($ip, 18, '...');
    }

    private function parseDateFilter(mixed $value, bool $startOfDay): ?CarbonInterface
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $dt = now()->parse($value);

            return $startOfDay ? $dt->startOfDay() : $dt->endOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function mapChartSeries(Collection $counts): array
    {
        $max = max((int) ($counts->max() ?: 1), 1);
        $tones = ['chart-1', 'chart-2', 'chart-3', 'chart-4', 'chart-5'];
        $series = [];
        $index = 0;

        foreach ($counts as $label => $value) {
            $numeric = (int) $value;
            $series[] = [
                'label' => (string) $label,
                'value' => $numeric,
                'percentage' => (int) round(($numeric / $max) * 100),
                'tone' => $tones[$index % count($tones)],
            ];
            $index++;
        }

        return $series;
    }

    private function sectionDefinitions(): array
    {
        return [
            'overview' => [
                'slug' => 'overview',
                'title' => 'Overview',
                'description' => 'Comprehensive visual summary of visitor locations, devices, average dwell time, registered vs guest traffic, page performance, and CMS API usage.',
                'href' => '/analitics/overview',
            ],
            'cms-reports' => [
                'slug' => 'cms-reports',
                'title' => 'CMS reports',
                'description' => 'Realtime visitor behavior tracking, per-page insights, and downloadable Excel or PDF reports.',
                'href' => '/analitics/cms-reports',
            ],
            'system-reports' => [
                'slug' => 'system-reports',
                'title' => 'System reports',
                'description' => 'Unified backend and frontend error logs, firewall security events, user auth audit, and report exports.',
                'href' => '/analitics/system-reports',
            ],
            'tracking-records' => [
                'slug' => 'tracking-records',
                'title' => 'Tracking records',
                'description' => 'Interactive global visitor distribution map with clickable geo pins and detailed user session inspection.',
                'href' => '/analitics/tracking-records',
            ],
        ];
    }
}
