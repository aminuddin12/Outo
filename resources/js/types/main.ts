export type MainLayoutVariant =
    | 'pages'
    | 'layouts'
    | 'modules'
    | 'automation'
    | 'components';

export type MainHighlightItem = {
    title: string;
    value: string;
    change: string;
    badge: string;
    tooltipTitle: string;
    tooltipDescription: string;
    group?: string;
};

export type MainChartTone =
    | 'chart-1'
    | 'chart-2'
    | 'chart-3'
    | 'chart-4'
    | 'chart-5';

export type MainChartVariant =
    | 'bar'
    | 'column'
    | 'donut'
    | 'pie'
    | 'trend'
    | 'area'
    | 'stacked'
    | 'radar';

export type MainChartSeriesItem = {
    label: string;
    value: number;
    percentage: number;
    tone: MainChartTone;
};

export type MainChartData = {
    title: string;
    description: string;
    unit: string;
    tooltipText: string;
    hasData?: boolean;
    emptyMessage?: string;
    series: MainChartSeriesItem[];
};

export type MainTableStatusTone = 'default' | 'secondary' | 'outline';

export type MainTableRow = {
    id: string;
    name: string;
    meta: string;
    category: string;
    status: string;
    statusTone: MainTableStatusTone;
    updated: string;
    hint: string;
    notes?: string;
};

export type MainTableWidgetConfig = {
    visibleColumns?: string[];
    pageSize?: number;
    showFilters?: boolean;
    showPagination?: boolean;
    showBulkActions?: boolean;
    striped?: boolean;
};

export type MainTableData = {
    caption: string;
    columns: string[];
    rows: MainTableRow[];
};

export type MainFeatureCard = {
    title: string;
    description: string;
    badge: string;
    group?: string;
};

export type MainBannerTone = 'warning' | 'danger' | 'info' | 'success';

export type MainSystemBanner = {
    id: string;
    tone: MainBannerTone;
    badge: string;
    title: string;
    message: string;
    actionLabel?: string;
    actionHref?: string;
};

export type MainWidgetType =
    | 'kpi_cards'
    | 'table'
    | 'chart'
    | 'feature_cards'
    | 'editor';

export type MainWidgetColSpan = 3 | 4 | 5 | 6 | 7 | 8 | 9 | 12;

export type MainWidgetSize = 'compact' | 'normal' | 'tall';

export type MainCardShape = 'rounded' | 'square' | 'pill' | 'soft';

export type MainEditorPreset = 'article' | 'email' | 'chat';

export type EditorFieldType =
    | 'text'
    | 'textarea'
    | 'email'
    | 'url'
    | 'number'
    | 'select'
    | 'checkbox'
    | 'tags'
    | 'richtext'
    | 'date';

export type EditorFieldSchema = {
    name: string;
    label: string;
    type: EditorFieldType;
    placeholder?: string;
    required?: boolean;
    options?: { value: string; label: string }[];
    preset?: MainEditorPreset;
    colSpan?: 1 | 2;
};

export type MainPanelWidgetConfig = {
    id: string;
    type: MainWidgetType;
    title: string;
    visible: boolean;
    order: number;
    colSpan: MainWidgetColSpan;
    size: MainWidgetSize;
    variant: string;
    dataSource?: string | null;
    cardShape?: MainCardShape | null;
    cardGroup?: string | null;
    maxItems?: number | null;
    cardOrder?: string[] | null;
    tableConfig?: MainTableWidgetConfig | null;
};

export type MainDataSourceCatalogItem = {
    key: string;
    label: string;
    description: string;
};

export type MainWidgetDataset = {
    highlights: MainHighlightItem[];
    chart: MainChartData;
    table: MainTableData;
    cards: MainFeatureCard[];
};

export type MainDataSourcesPayload = {
    catalog: MainDataSourceCatalogItem[];
    datasets: Record<string, MainWidgetDataset>;
};

export type UserPanelLayoutData = {
    section_slug: string;
    layout_mode: 'grid' | 'stacked';
    columns: 6 | 12;
    density: 'compact' | 'comfortable' | 'relaxed';
    widgets: MainPanelWidgetConfig[];
    is_customized: boolean;
    updated_at?: string | null;
};

export type MainSectionData = {
    slug: string;
    title: string;
    description: string;
    href: string;
    badge: string;
    layoutVariant: MainLayoutVariant;
    systemBanners?: MainSystemBanner[];
    highlights: MainHighlightItem[];
    chart: MainChartData;
    table: MainTableData;
    cards: MainFeatureCard[];
    dataSources?: MainDataSourcesPayload | null;
};
