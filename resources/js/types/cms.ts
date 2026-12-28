import type { PublicFooterColumn, PublicLink } from './public';

export type CmsSummaryCard = {
    title: string;
    subtitle: string;
    badge: string;
};

export type CmsWorkspaceLayoutType = 'table' | 'blocks' | 'grid';

export type CmsWorkspace = {
    title: string;
    description: string;
    layoutType: CmsWorkspaceLayoutType;
    columns: string[];
    rowCount: number;
};

export type CmsModuleData = {
    slug: string;
    title: string;
    description: string;
    href: string;
    primaryActionLabel: string;
    summaryCards: CmsSummaryCard[];
    workspace: CmsWorkspace;
};

export type CmsKpiCard = {
    id: string;
    title: string;
    value: string;
    subtitle: string;
    badge: string;
};

export type CmsLayoutConfigData = {
    id: number | null;
    module_key: string;
    kpi_columns_mobile: number;
    kpi_columns_desktop: number;
    density: 'compact' | 'comfortable' | 'spacious';
    surface_variant: 'default' | 'elevated' | 'muted';
    show_tabs: boolean;
    default_view_mode: 'table' | 'builder' | 'grid' | 'cards';
    visible_kpis: string[];
    visible_columns: string[];
    public_rhythm: 'compact' | 'default' | 'spacious';
    updated_by?: number | null;
    updated_at?: string | null;
};

export type CmsSectionRecord = {
    id: number;
    public_page_id: number;
    page_title?: string | null;
    page_slug?: string | null;
    section_key: string;
    type:
        | 'hero'
        | 'features'
        | 'showcase'
        | 'articles'
        | 'faq'
        | 'cta'
        | 'ad_slot';
    payload: Record<string, unknown>;
    translations?: Record<string, Record<string, unknown>>;
    sort_order: number;
    is_active: boolean;
    updated_at?: string | null;
};

export type CmsMediaRecord = {
    id: number;
    uuid: string;
    model_type?: string;
    model_id?: number;
    collection_name: string;
    name: string;
    file_name: string;
    mime_type: string;
    size: number;
    url: string;
    thumb_url: string;
    optimized_url: string;
    custom_properties?: Record<string, unknown>;
    created_at?: string | null;
};

export type CmsPageStatus = 'published' | 'need_review' | 'draft' | 'deleted' | 'scheduled';

export type CmsPageRecord = {
    id: number;
    slug: string;
    title: string;
    description: string;
    meta_title?: string | null;
    meta_description?: string | null;
    meta_keywords?: string | null;
    canonical_url?: string | null;
    robots?: string | null;
    og_title?: string | null;
    og_description?: string | null;
    og_image?: string | null;
    og_media_type?: 'image' | 'video';
    og_video_url?: string | null;
    structured_data?: Record<string, unknown> | null;
    tracking_config?: Record<string, unknown> | null;
    is_published: boolean;
    status?: CmsPageStatus;
    is_nav_visible: boolean;
    sort_order: number;
    header_navigation_id?: number | null;
    footer_navigation_id?: number | null;
    header_navigation_name?: string | null;
    footer_navigation_name?: string | null;
    created_by?: number | null;
    updated_by?: number | null;
    created_by_name?: string | null;
    updated_by_name?: string | null;
    views_count?: number;
    available_locales?: string[];
    system_notices?: string[];
    published_at?: string | null;
    deleted_at?: string | null;
    purge_at?: string | null;
    is_deleted?: boolean;
    deletion_archive_status?: string | null;
    tags: string[];
    sections: CmsSectionRecord[];
    media: CmsMediaRecord[];
    translations: Record<string, Record<string, string | null>>;
    updated_at?: string | null;
};

export type CmsPageInsightItem = {
    id: number;
    slug: string;
    title: string;
    status: CmsPageStatus;
    views: number;
    events_count: number;
    avg_duration_ms: number;
    avg_scroll_depth: number;
    sections_count: number;
    locales_count: number;
};

export type CmsPageInsightsData = {
    perPage: CmsPageInsightItem[];
    statusDistribution: {
        published: number;
        need_review: number;
        draft: number;
        deleted: number;
    };
    totalViews: number;
};

export type CmsTrackerEventItem = {
    id: number;
    slug: string;
    event_type: 'scroll' | 'click' | 'search' | 'navigation';
    scroll_depth?: number | null;
    target_label?: string | null;
    from_slug?: string | null;
    to_slug?: string | null;
    search_query?: string | null;
    duration_ms: number;
    device_type: string;
    locale: string;
    created_at?: string | null;
};

export type CmsPageTrackerData = {
    summary: {
        scroll: number;
        click: number;
        search: number;
        navigation: number;
        avg_scroll_depth: number;
        avg_duration_ms: number;
    };
    topClicks: { slug: string; target_label: string; count: number }[];
    topSearches: { query: string; count: number }[];
    topTransitions: { from_slug: string; to_slug: string; count: number }[];
    events: CmsTrackerEventItem[];
};

export type CmsNavigationRecord = {
    id: number;
    name: string;
    slug: string;
    scope: 'combined' | 'header' | 'footer';
    brand_name?: string | null;
    tagline?: string | null;
    logo_url?: string | null;
    nav_items: PublicLink[];
    cta_actions: { label: string; href: string; variant?: string }[];
    footer_columns: PublicFooterColumn[];
    copyright_text?: string | null;
    style_variant: 'default' | 'minimal' | 'centered' | 'floating';
    is_default: boolean;
    is_active: boolean;
    assigned_pages_count: number;
    updated_at?: string | null;
};

export type CmsTagRecord = {
    id: number;
    name: string;
    slug: string;
    type: string;
    usage_count: number;
};

export type CmsDeletionArchiveRecord = {
    id: number;
    deletion_group: string;
    resource_type: string;
    resource_id: number;
    resource_slug?: string | null;
    status: string;
    checksum?: string | null;
    expires_at?: string | null;
    verified_at?: string | null;
    restored_at?: string | null;
    created_at?: string | null;
    downloadable: boolean;
};

export type CmsRevisionRecord = {
    id: number;
    revision_number: number;
    revisionable_type: string;
    revisionable_id: number;
    user_id?: number | null;
    user_name?: string | null;
    payload: Record<string, unknown>;
    is_published: boolean;
    created_at?: string | null;
};
