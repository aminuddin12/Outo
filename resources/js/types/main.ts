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
};

export type MainChartTone =
    | 'chart-1'
    | 'chart-2'
    | 'chart-3'
    | 'chart-4'
    | 'chart-5';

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
};

export type MainSectionData = {
    slug: string;
    title: string;
    description: string;
    href: string;
    badge: string;
    layoutVariant: MainLayoutVariant;
    highlights: MainHighlightItem[];
    chart: MainChartData;
    table: MainTableData;
    cards: MainFeatureCard[];
};
