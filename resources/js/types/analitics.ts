import type { MainChartData } from './main';

export type AnaliticsKpiCard = {
    id: string;
    title: string;
    value: string;
    subtitle: string;
    badge: string;
};

export type AnaliticsSectionMeta = {
    slug: 'overview' | 'cms-reports' | 'system-reports' | 'tracking-records';
    title: string;
    description: string;
    href: string;
};

export type AnaliticsOverviewSummaryStats = {
    totalVisits: number;
    realHumanVisits: number;
    botVisits: number;
    blockedVisits: number;
    registeredRecords: number;
    guestRecords: number;
    registeredUsersTotal: number;
    authLoginsTotal: number;
    avgDurationMs: number;
    avgScrollDepth: number;
    cmsApiTotal: number;
    cmsApiAvgLatencyMs: number;
    gpsVerifiedCount: number;
    totalEvents: number;
};

export type AnaliticsOverviewPayload = {
    kpis: AnaliticsKpiCard[];
    summaryStats: AnaliticsOverviewSummaryStats;
    charts: {
        trafficTrend: MainChartData;
        visitorAuthSplit: MainChartData;
        realVisitsVsBots: MainChartData;
        accessLocations: MainChartData;
        geoPrecision: MainChartData;
        devices: MainChartData;
        browsers: MainChartData;
        operatingSystems: MainChartData;
        pagePerformanceViews: MainChartData;
        averageDurationPerPage: MainChartData;
        pagePerformanceScroll: MainChartData;
        behaviorActions: MainChartData;
        cmsApiEndpoints: MainChartData;
        cmsApiMethods: MainChartData;
        languages: MainChartData;
        systemHealth: MainChartData;
    };
    generatedAt: string;
};

export type AnaliticsVisitorRecord = {
    id: string;
    raw_id: number;
    record_type: 'visit' | 'action';
    visitor_key: string;
    slug: string;
    requested_slug: string;
    action_name: string;
    action_detail: string;
    scroll_depth: number | null;
    target_label: string | null;
    search_query: string | null;
    from_slug: string | null;
    to_slug: string | null;
    duration_ms: number;
    device_type: string;
    browser: string;
    os: string;
    language: string;
    continent?: string;
    country_code: string;
    country_name: string;
    region_name: string;
    city: string;
    district?: string;
    village?: string;
    location_label: string;
    latitude: number | null;
    longitude: number | null;
    accuracy_meters?: number | null;
    geo_source?: string;
    geo_permission?: string;
    timezone: string;
    screen_resolution: string;
    ip_masked: string;
    ip_hash: string;
    user_id?: number | null;
    user_type?: 'registered' | 'guest' | 'bot';
    user_name: string;
    user_email: string | null;
    user_agent: string;
    referer: string;
    status_code: number;
    risk_score: number;
    is_bot: boolean;
    is_blocked: boolean;
    block_reason: string | null;
    occurred_at: string | null;
};

export type AnaliticsPageReportRow = {
    id: number;
    slug: string;
    title: string;
    status: string;
    views: number;
    unique_visitors: number;
    events_count: number;
    avg_duration_ms: number;
    avg_scroll_depth: number;
    sections_count: number;
    top_device: string;
    top_language: string;
    last_visited_at: string | null;
};

export type AnaliticsGroupedIpReport = {
    id: string;
    ip_key: string;
    ip_masked: string;
    ip_hash: string;
    user_type?: 'registered' | 'guest' | 'bot';
    user_name: string;
    user_email: string | null;
    slug: string;
    requested_slug: string;
    pages_visited: string[];
    action_name: string;
    action_detail: string;
    actions_summary: string[];
    total_records: number;
    visits_count: number;
    actions_count: number;
    duration_ms: number;
    device_type: string;
    browser: string;
    os: string;
    screen_resolution: string;
    language: string;
    languages: string[];
    continent?: string;
    country_code: string;
    country_name: string;
    region_name: string;
    city: string;
    district?: string;
    village?: string;
    location_label: string;
    latitude: number | null;
    longitude: number | null;
    accuracy_meters?: number | null;
    geo_source?: string;
    geo_permission?: string;
    timezone: string;
    user_agent: string;
    referer: string;
    status_code: number;
    risk_score: number;
    is_bot: boolean;
    is_blocked: boolean;
    first_seen_at: string | null;
    occurred_at: string | null;
    actions: AnaliticsVisitorRecord[];
};

export type CmsReportsPayload = {
    kpis: AnaliticsKpiCard[];
    allReports: AnaliticsGroupedIpReport[];
    pagesReports: AnaliticsPageReportRow[];
    availableSlugs: string[];
    generatedAt: string;
};

export type SystemErrorLogRecord = {
    id: string;
    source: string;
    level: string;
    category: string;
    message: string;
    url: string;
    route_name: string;
    stack_trace: string;
    user_name: string;
    ip_address: string;
    user_agent: string;
    context: Record<string, unknown>;
    occurred_at: string | null;
};

export type SystemSecurityRecord = {
    id: string;
    category: string;
    severity: string;
    ip_address: string;
    reason: string;
    target: string;
    risk_score: number;
    status_code: number;
    device_type: string;
    user_agent: string;
    details: Record<string, unknown>;
    occurred_at: string | null;
};

export type SystemUserDirectoryRecord = {
    id: number;
    name: string;
    email: string;
    roles: string[];
    locale: string;
    is_verified: boolean;
    two_factor_enabled: boolean;
    login_count: number;
    failed_count: number;
    actions_count: number;
    last_login_at: string | null;
    created_at: string | null;
};

export type SystemUserActionRecord = {
    id: string;
    category: string;
    user_id: number | null;
    user_name: string;
    email: string;
    event_type: string;
    status: string;
    description: string;
    ip_address: string;
    device_type: string;
    browser: string;
    os: string;
    location: string;
    metadata: Record<string, unknown>;
    occurred_at: string | null;
};

export type SystemReportsPayload = {
    kpis: AnaliticsKpiCard[];
    logs: SystemErrorLogRecord[];
    securityLogs: SystemSecurityRecord[];
    securityChart: MainChartData;
    userDirectory: SystemUserDirectoryRecord[];
    userActionsLogs: SystemUserActionRecord[];
    generatedAt: string;
};

export type TrackingVisitorProfile = {
    visitor_key: string;
    user_type?: 'registered' | 'guest' | 'bot';
    user_name: string;
    user_email: string | null;
    ip_masked: string;
    ip_hash: string;
    device_type: string;
    browser: string;
    os: string;
    language: string;
    screen_resolution: string;
    timezone: string;
    continent?: string;
    country_code: string;
    country_name: string;
    region_name: string;
    city: string;
    district?: string;
    village?: string;
    geo_source?: string;
    latitude: number | null;
    longitude: number | null;
    visits_count: number;
    actions_count: number;
    last_seen_at: string | null;
    pages_visited: string[];
    timeline: AnaliticsVisitorRecord[];
};

export type TrackingMapPoint = {
    id: string;
    continent?: string;
    country_code: string;
    country_name: string;
    region_name: string;
    city: string;
    district?: string;
    village?: string;
    geo_source?: string;
    latitude: number;
    longitude: number;
    timezone: string;
    total_records: number;
    visits_count: number;
    actions_count: number;
    unique_visitors: number;
    blocked_count: number;
    last_seen_at: string | null;
    languages: string[];
    devices: string[];
    user_types?: string[];
    visitors: TrackingVisitorProfile[];
};

export type TrackingCountryBreakdownRow = {
    id: string;
    country_code: string;
    country_name: string;
    continent: string;
    unique_visitors: number;
    visits_count: number;
    actions_count: number;
    total_records: number;
    registered_count: number;
    guest_count: number;
    last_seen_at: string | null;
};

export type TrackingOsBreakdownRow = {
    id: string;
    os: string;
    unique_visitors: number;
    visits_count: number;
    actions_count: number;
    total_records: number;
    top_browser: string;
    top_device: string;
    last_seen_at: string | null;
};

export type TrackingTimeBreakdownRow = {
    id: string;
    date: string;
    time_slot: string;
    user_type: string;
    unique_visitors: number;
    visits_count: number;
    actions_count: number;
    total_records: number;
    top_page: string;
    last_seen_at: string | null;
};

export type TrackingRecordsPayload = {
    kpis: AnaliticsKpiCard[];
    mapPoints: TrackingMapPoint[];
    records: AnaliticsVisitorRecord[];
    countryBreakdown?: TrackingCountryBreakdownRow[];
    osBreakdown?: TrackingOsBreakdownRow[];
    timeBreakdown?: TrackingTimeBreakdownRow[];
    countryChart?: MainChartData;
    osChart?: MainChartData;
    timeChart?: MainChartData;
    generatedAt: string;
};
