<script setup lang="ts">
import {
    BarChart3,
    Download,
    Eye,
    FileSpreadsheet,
    FileText,
    PieChart,
    Table2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    AnaliticsDetailDialog,
    type AnaliticsDetailPayload,
} from '@/components/cms/analytics/dialogs';
import { CmsDataTable, type CmsDataColumnDef } from '@/components/cms/tables';
import { MetricChartWidget } from '@/components/main/charts';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import reportsConfig from '@/configs/analitics/reports.json';
import workspaceConfig from '@/configs/analitics/workspace.json';
import {
    formatDateFirst,
    formatDateOnly,
    formatTimeOnly,
    resolveUserTypeLabel,
} from '@/lib/dateTime';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    AnaliticsGroupedIpReport,
    AnaliticsPageReportRow,
    CmsReportsPayload,
    MainChartData,
    MainChartTone,
    MainChartVariant,
} from '@/types';

type TabKey = 'all_reports' | 'pages_reports' | 'export_reports';
type PageMetricKey =
    | 'views'
    | 'unique_visitors'
    | 'events_count'
    | 'avg_scroll_depth'
    | 'avg_duration_ms';

type Props = {
    reportData: CmsReportsPayload;
    canExport?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    canExport: false,
});

const { t } = useI18n();
const workspaceStyles = computed(() => resolveSlotClasses(workspaceConfig));
const styles = computed(() => resolveSlotClasses(reportsConfig));

const activeTab = ref<TabKey>('all_reports');
const isDetailOpen = ref(false);
const activeDetail = ref<AnaliticsDetailPayload | null>(null);

const chartVariant = ref<MainChartVariant>('bar');
const pageMetric = ref<PageMetricKey>('views');

const exportScope = ref<'all_reports' | 'pages_summary'>('all_reports');
const exportSlug = ref<string>('all');
const exportFromDate = ref<string>('');
const exportToDate = ref<string>('');

const openVisitorGroupDetail = (record: AnaliticsGroupedIpReport): void => {
    activeDetail.value = { kind: 'visitor_group', record };
    isDetailOpen.value = true;
};

const openPageDetail = (record: AnaliticsPageReportRow): void => {
    activeDetail.value = { kind: 'page', record };
    isDetailOpen.value = true;
};

const allReportColumns = computed<CmsDataColumnDef<AnaliticsGroupedIpReport>[]>(
    () => [
        {
            key: 'occurred_at',
            label: t('Date & Time'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
            filterValue: (row) => formatDateOnly(row.occurred_at),
        },
        {
            key: 'visitor',
            label: t('Visitor & Type'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
            filterValue: (row) => resolveUserTypeLabel(row),
            predefinedOptions: ['Registered', 'Guest', 'Bot'],
        },
        {
            key: 'pages_visited',
            label: t('Pages Visited'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
            filterValue: (row) =>
                row.pages_visited.length > 0
                    ? row.pages_visited.map((p) => `/${p}`)
                    : [`/${row.slug}`],
        },
        {
            key: 'actions_summary',
            label: t('Actions Summary'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
            filterValue: (row) =>
                row.actions_summary.length > 0
                    ? row.actions_summary
                    : [row.action_name],
        },
        {
            key: 'device_type',
            label: t('Device & Browser'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
            filterValue: (row) => `${row.device_type} · ${row.browser}`,
        },
        {
            key: 'location_label',
            label: t('Location'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
        },
        {
            key: 'language',
            label: t('Language'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
            filterValue: (row) =>
                row.languages.length > 0
                    ? row.languages.map((l) => String(l).toUpperCase())
                    : [String(row.language ?? 'en').toUpperCase()],
        },
        {
            key: 'metrics',
            label: t('Duration & Status'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
            filterValue: (row) =>
                row.is_blocked ? 'Blocked' : `HTTP ${row.status_code}`,
        },
        {
            key: 'actions',
            label: t('Detail'),
            filterable: false,
            hideable: false,
            alignRight: true,
        },
    ],
);

const pageReportColumns = computed<CmsDataColumnDef<AnaliticsPageReportRow>[]>(
    () => [
        {
            key: 'title',
            label: t('Page Title'),
            filterable: false,
            hideable: false,
        },
        {
            key: 'slug',
            label: t('Slug'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
            filterValue: (row) => `/${row.slug}`,
        },
        {
            key: 'status',
            label: t('Status'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
        },
        {
            key: 'views',
            label: t('Visits'),
            filterable: false,
            hideable: true,
            defaultVisible: true,
        },
        {
            key: 'unique_visitors',
            label: t('Unique Visitors'),
            filterable: false,
            hideable: true,
            defaultVisible: true,
        },
        {
            key: 'events_count',
            label: t('Actions'),
            filterable: false,
            hideable: true,
            defaultVisible: true,
        },
        {
            key: 'engagement',
            label: t('Scroll & Dwell'),
            filterable: false,
            hideable: true,
            defaultVisible: true,
        },
        {
            key: 'audience',
            label: t('Top Device & Lang'),
            filterable: true,
            hideable: true,
            defaultVisible: true,
            filterValue: (row) =>
                `${row.top_device} · ${String(row.top_language).toUpperCase()}`,
        },
        {
            key: 'actions',
            label: t('Detail'),
            filterable: false,
            hideable: false,
            alignRight: true,
        },
    ],
);

const tones: MainChartTone[] = [
    'chart-1',
    'chart-2',
    'chart-3',
    'chart-4',
    'chart-5',
];

const chartVariants: { value: MainChartVariant; label: string }[] = [
    { value: 'bar', label: 'Bar' },
    { value: 'column', label: 'Column' },
    { value: 'donut', label: 'Donut' },
    { value: 'pie', label: 'Pie' },
    { value: 'trend', label: 'Trend' },
    { value: 'area', label: 'Area' },
    { value: 'stacked', label: 'Stacked' },
    { value: 'radar', label: 'Radar' },
];

const pagePerformanceChart = computed<MainChartData>(() => {
    const sorted = [...(props.reportData.pagesReports ?? [])]
        .sort(
            (a, b) => Number(b[pageMetric.value]) - Number(a[pageMetric.value]),
        )
        .slice(0, 8);

    const maxVal = Math.max(
        ...sorted.map((item) => Number(item[pageMetric.value] ?? 0)),
        1,
    );

    return {
        title: t('Page Traffic & Engagement'),
        description: t(
            'Realtime breakdown of visits and visitor actions per CMS page',
        ),
        unit: pageMetric.value === 'avg_duration_ms' ? 'ms' : '',
        tooltipText: t(
            'Live database aggregate across public_visit_logs and public_page_events',
        ),
        hasData: sorted.some((item) => Number(item[pageMetric.value]) > 0),
        series: sorted.map((row, idx) => ({
            label: row.title || `/${row.slug}`,
            value: Number(row[pageMetric.value] ?? 0),
            percentage: Math.round(
                (Number(row[pageMetric.value] ?? 0) / maxVal) * 100,
            ),
            tone: tones[idx % tones.length],
        })),
    };
});

const deviceMixChart = computed<MainChartData>(() => {
    const counts = new Map<string, number>();
    props.reportData.allReports.forEach((row) => {
        const key = row.device_type || 'desktop';
        counts.set(key, (counts.get(key) ?? 0) + 1);
    });

    const total = Math.max(props.reportData.allReports.length, 1);
    const entries = Array.from(counts.entries());

    return {
        title: t('Visitor Device Distribution'),
        description: t('Desktop, mobile, tablet, and bot traffic breakdown'),
        unit: t('visitors'),
        tooltipText: t(
            'Grouped by unique visitor IP address and parsed user-agents',
        ),
        hasData: entries.length > 0,
        series: entries.map(([label, value], idx) => ({
            label: String(label).toUpperCase(),
            value,
            percentage: Math.round((value / total) * 100),
            tone: tones[idx % tones.length],
        })),
    };
});

const buildExportUrl = (format: 'excel' | 'pdf'): string => {
    const params = new URLSearchParams();
    params.set('scope', exportScope.value);
    if (exportSlug.value && exportSlug.value !== 'all') {
        params.set('slug', exportSlug.value);
    }
    if (exportFromDate.value) {
        params.set('from_date', exportFromDate.value);
    }
    if (exportToDate.value) {
        params.set('to_date', exportToDate.value);
    }

    return `/api/v1/analitics/cms-reports/export/${format}?${params.toString()}`;
};

const triggerExport = (format: 'excel' | 'pdf'): void => {
    window.location.href = buildExportUrl(format);
};
</script>

<template>
    <div :class="styles.stack">
        <div :class="workspaceStyles.tabBar">
            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'all_reports'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'all_reports'"
            >
                <Table2 :class="workspaceStyles.iconSm" />
                <span>{{ t('All reports') }}</span>
                <Badge variant="secondary">
                    {{ props.reportData.allReports.length }}
                </Badge>
            </button>

            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'pages_reports'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'pages_reports'"
            >
                <BarChart3 :class="workspaceStyles.iconSm" />
                <span>{{ t('Pages Reports') }}</span>
                <Badge variant="secondary">
                    {{ props.reportData.pagesReports.length }}
                </Badge>
            </button>

            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'export_reports'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'export_reports'"
            >
                <Download :class="workspaceStyles.iconSm" />
                <span>{{ t('Export reports') }}</span>
            </button>
        </div>

        <div
            v-if="activeTab === 'all_reports'"
            :class="workspaceStyles.panelCard"
        >
            <div :class="workspaceStyles.panelHeader">
                <div :class="workspaceStyles.panelTitleWrap">
                    <h2 :class="workspaceStyles.panelTitle">
                        {{ t('All Visitor & Behavior Reports') }}
                    </h2>
                    <p :class="workspaceStyles.panelDescription">
                        {{
                            t(
                                'Grouped by unique visitor IP address. Click Detail to inspect every recorded action in a dedicated table.',
                            )
                        }}
                    </p>
                </div>
            </div>

            <div :class="workspaceStyles.panelBody">
                <CmsDataTable
                    :rows="props.reportData.allReports"
                    :columns="allReportColumns"
                    :selectable="false"
                    row-key="id"
                    :search-placeholder="
                        t(
                            'Search IP, visitor, page, device, location, language...',
                        )
                    "
                    :search-fields="[
                        'ip_masked',
                        'user_name',
                        'slug',
                        'action_name',
                        'action_detail',
                        'device_type',
                        'browser',
                        'os',
                        'location_label',
                        'language',
                        (row) => row.pages_visited.join(' '),
                    ]"
                >
                    <template #cell-occurred_at="{ row }">
                        <div :class="styles.cellStack">
                            <span :class="styles.cellPrimary">
                                {{ formatDateOnly(row.occurred_at) }}
                            </span>
                            <span :class="styles.cellSecondary">
                                {{ formatTimeOnly(row.occurred_at) }}
                            </span>
                            <span :class="styles.cellMono">
                                {{ row.ip_masked }}
                            </span>
                        </div>
                    </template>

                    <template #cell-visitor="{ row }">
                        <div :class="styles.cellStack">
                            <span :class="styles.cellPrimary">
                                {{ row.user_name }}
                            </span>
                            <div :class="styles.badgeRow">
                                <Badge
                                    :variant="
                                        resolveUserTypeLabel(row) ===
                                        'Registered'
                                            ? 'default'
                                            : resolveUserTypeLabel(row) ===
                                                'Bot'
                                              ? 'destructive'
                                              : 'secondary'
                                    "
                                >
                                    {{ t(resolveUserTypeLabel(row)) }}
                                </Badge>
                            </div>
                        </div>
                    </template>

                    <template #cell-pages_visited="{ row }">
                        <div :class="styles.cellStack">
                            <div :class="styles.badgeRow">
                                <Badge
                                    v-for="pageSlug in row.pages_visited.slice(
                                        0,
                                        3,
                                    )"
                                    :key="pageSlug"
                                    variant="outline"
                                >
                                    /{{ pageSlug }}
                                </Badge>
                                <Badge
                                    v-if="row.pages_visited.length > 3"
                                    variant="secondary"
                                >
                                    +{{ row.pages_visited.length - 3 }}
                                </Badge>
                            </div>
                            <span :class="styles.cellSecondary">
                                {{ row.visits_count }} {{ t('visits') }} ·
                                {{ row.actions_count }} {{ t('actions') }}
                            </span>
                        </div>
                    </template>

                    <template #cell-actions_summary="{ row }">
                        <div :class="styles.cellStack">
                            <div :class="styles.badgeRow">
                                <Badge variant="secondary">
                                    {{ row.total_records }} {{ t('events') }}
                                </Badge>
                                <Badge
                                    v-for="act in row.actions_summary.slice(
                                        0,
                                        2,
                                    )"
                                    :key="act"
                                    variant="outline"
                                >
                                    {{ act }}
                                </Badge>
                            </div>
                            <span :class="styles.cellSecondary">
                                {{ row.action_detail }}
                            </span>
                        </div>
                    </template>

                    <template #cell-device_type="{ row }">
                        <div :class="styles.cellStack">
                            <span :class="styles.cellPrimary">
                                {{ row.device_type }} · {{ row.browser }}
                            </span>
                            <span :class="styles.cellSecondary">
                                {{ row.os }} · {{ row.screen_resolution }}
                            </span>
                        </div>
                    </template>

                    <template #cell-location_label="{ row }">
                        <div :class="styles.cellStack">
                            <span :class="styles.cellPrimary">
                                {{ row.location_label }}
                            </span>
                            <div :class="styles.badgeRow">
                                <Badge
                                    :variant="
                                        row.geo_source === 'browser_gps'
                                            ? 'default'
                                            : 'outline'
                                    "
                                >
                                    {{
                                        row.geo_source === 'browser_gps'
                                            ? `GPS${row.accuracy_meters ? ` ±${row.accuracy_meters}m` : ''}`
                                            : row.geo_source || 'ip_fallback'
                                    }}
                                </Badge>
                                <span :class="styles.cellSecondary">
                                    {{ row.timezone }}
                                </span>
                            </div>
                        </div>
                    </template>

                    <template #cell-language="{ row }">
                        <div :class="styles.badgeRow">
                            <Badge
                                v-for="lang in row.languages"
                                :key="lang"
                                variant="secondary"
                            >
                                {{ String(lang ?? 'en').toUpperCase() }}
                            </Badge>
                        </div>
                    </template>

                    <template #cell-metrics="{ row }">
                        <div :class="styles.badgeRow">
                            <Badge
                                :variant="
                                    row.is_blocked ? 'destructive' : 'outline'
                                "
                            >
                                HTTP {{ row.status_code }}
                            </Badge>
                            <Badge variant="secondary">
                                {{ row.duration_ms }} ms
                            </Badge>
                        </div>
                    </template>

                    <template #cell-actions="{ row }">
                        <div :class="styles.actionGroup">
                            <Button
                                variant="outline"
                                size="sm"
                                @click="openVisitorGroupDetail(row)"
                            >
                                <Eye :class="styles.iconXs" />
                                <span>{{ t('View') }}</span>
                            </Button>
                        </div>
                    </template>
                </CmsDataTable>
            </div>
        </div>

        <div v-else-if="activeTab === 'pages_reports'" :class="styles.stack">
            <div :class="styles.chartControlsCard">
                <div :class="styles.chartControlsHeader">
                    <div :class="workspaceStyles.panelTitleWrap">
                        <h2 :class="workspaceStyles.panelTitle">
                            {{ t('Pages Analytics & Charts') }}
                        </h2>
                        <p :class="workspaceStyles.panelDescription">
                            {{
                                t(
                                    'Visual comparison of traffic, unique visitors, engagement depth, and device mix per public page.',
                                )
                            }}
                        </p>
                    </div>

                    <div :class="styles.filterFields">
                        <Select v-model="pageMetric">
                            <SelectTrigger :class="styles.selectMedium">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="views">
                                    {{ t('Total Visits') }}
                                </SelectItem>
                                <SelectItem value="unique_visitors">
                                    {{ t('Unique Visitors') }}
                                </SelectItem>
                                <SelectItem value="events_count">
                                    {{ t('Behavior Actions') }}
                                </SelectItem>
                                <SelectItem value="avg_scroll_depth">
                                    {{ t('Avg Scroll Depth') }}
                                </SelectItem>
                                <SelectItem value="avg_duration_ms">
                                    {{ t('Avg Dwell Time') }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <div :class="styles.switcherGroup">
                            <button
                                v-for="item in chartVariants"
                                :key="item.value"
                                type="button"
                                :class="
                                    chartVariant === item.value
                                        ? styles.switchBtnActive
                                        : styles.switchBtnIdle
                                "
                                @click="chartVariant = item.value"
                            >
                                <PieChart
                                    v-if="item.value === 'donut'"
                                    :class="styles.iconXs"
                                />
                                <span>{{ t(item.label) }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div :class="styles.chartSection">
                    <MetricChartWidget
                        :chart="pagePerformanceChart"
                        :variant="chartVariant"
                    />
                    <MetricChartWidget
                        :chart="deviceMixChart"
                        variant="donut"
                    />
                </div>
            </div>

            <div :class="workspaceStyles.panelCard">
                <div :class="workspaceStyles.panelHeader">
                    <div :class="workspaceStyles.panelTitleWrap">
                        <h2 :class="workspaceStyles.panelTitle">
                            {{ t('Pages Reports Directory') }}
                        </h2>
                        <p :class="workspaceStyles.panelDescription">
                            {{
                                t(
                                    'Read-only visit and engagement metrics per CMS page without editing controls.',
                                )
                            }}
                        </p>
                    </div>
                </div>

                <div :class="workspaceStyles.panelBody">
                    <CmsDataTable
                        :rows="props.reportData.pagesReports"
                        :columns="pageReportColumns"
                        :selectable="false"
                        row-key="id"
                        :search-placeholder="t('Search page title or slug...')"
                        :search-fields="['title', 'slug', 'status']"
                    >
                        <template #cell-slug="{ row }">
                            <span :class="styles.cellMono"
                                >/{{ row.slug }}</span
                            >
                        </template>

                        <template #cell-status="{ row }">
                            <Badge variant="outline">{{ row.status }}</Badge>
                        </template>

                        <template #cell-engagement="{ row }">
                            <div :class="styles.badgeRow">
                                <Badge variant="secondary">
                                    {{ row.avg_scroll_depth }}%
                                </Badge>
                                <Badge variant="outline">
                                    {{
                                        (row.avg_duration_ms / 1000).toFixed(1)
                                    }}s
                                </Badge>
                            </div>
                        </template>

                        <template #cell-audience="{ row }">
                            <span :class="styles.cellPrimary">
                                {{ row.top_device }} ·
                                {{ String(row.top_language).toUpperCase() }}
                            </span>
                        </template>

                        <template #cell-actions="{ row }">
                            <div :class="styles.actionGroup">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="openPageDetail(row)"
                                >
                                    <Eye :class="styles.iconXs" />
                                    <span>{{ t('View') }}</span>
                                </Button>
                            </div>
                        </template>
                    </CmsDataTable>
                </div>
            </div>
        </div>

        <div
            v-else-if="activeTab === 'export_reports'"
            :class="workspaceStyles.panelCard"
        >
            <div :class="workspaceStyles.panelHeader">
                <div :class="workspaceStyles.panelTitleWrap">
                    <h2 :class="workspaceStyles.panelTitle">
                        {{ t('Export CMS Reports (PDF & Excel)') }}
                    </h2>
                    <p :class="workspaceStyles.panelDescription">
                        {{
                            t(
                                'Download filtered CMS tracking reports in Excel (.xlsx) or formatted PDF format.',
                            )
                        }}
                    </p>
                </div>
            </div>

            <div :class="workspaceStyles.panelBody">
                <div :class="styles.stack">
                    <div v-if="!props.canExport" :class="styles.noticeBanner">
                        {{
                            t(
                                'Export permissions are restricted to Admin and Superadmin roles.',
                            )
                        }}
                    </div>

                    <div :class="styles.filterToolbar">
                        <div :class="styles.filterFields">
                            <div :class="styles.fieldGroup">
                                <Label>{{ t('Report Scope') }}</Label>
                                <Select v-model="exportScope">
                                    <SelectTrigger :class="styles.selectMedium">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all_reports">
                                            {{ t('All Visitor Reports') }}
                                        </SelectItem>
                                        <SelectItem value="pages_summary">
                                            {{ t('Pages Reports Summary') }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div :class="styles.fieldGroup">
                                <Label>{{ t('Page Filter') }}</Label>
                                <Select v-model="exportSlug">
                                    <SelectTrigger :class="styles.selectMedium">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            {{ t('All Pages') }}
                                        </SelectItem>
                                        <SelectItem
                                            v-for="slug in props.reportData
                                                .availableSlugs"
                                            :key="slug"
                                            :value="slug"
                                        >
                                            /{{ slug }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div :class="styles.fieldGroup">
                                <Label>{{ t('From Date') }}</Label>
                                <Input
                                    v-model="exportFromDate"
                                    type="date"
                                    :class="styles.dateInput"
                                />
                            </div>

                            <div :class="styles.fieldGroup">
                                <Label>{{ t('To Date') }}</Label>
                                <Input
                                    v-model="exportToDate"
                                    type="date"
                                    :class="styles.dateInput"
                                />
                            </div>
                        </div>
                    </div>

                    <div :class="styles.exportGrid">
                        <div :class="styles.exportCard">
                            <div :class="styles.exportHeader">
                                <div>
                                    <div :class="styles.exportTitle">
                                        {{ t('Excel Spreadsheet (.xlsx)') }}
                                    </div>
                                    <p :class="styles.exportDesc">
                                        {{
                                            t(
                                                'Structured tabular export ideal for spreadsheet filtering and pivot analysis.',
                                            )
                                        }}
                                    </p>
                                </div>
                                <FileSpreadsheet :class="styles.iconSm" />
                            </div>
                            <div :class="styles.exportActions">
                                <Button
                                    :disabled="!props.canExport"
                                    @click="triggerExport('excel')"
                                >
                                    <Download :class="styles.iconXs" />
                                    <span>{{ t('Download Excel') }}</span>
                                </Button>
                            </div>
                        </div>

                        <div :class="styles.exportCard">
                            <div :class="styles.exportHeader">
                                <div>
                                    <div :class="styles.exportTitle">
                                        {{ t('Executive PDF Report (.pdf)') }}
                                    </div>
                                    <p :class="styles.exportDesc">
                                        {{
                                            t(
                                                'Print-ready landscape PDF including KPI summaries and visitor telemetry tables.',
                                            )
                                        }}
                                    </p>
                                </div>
                                <FileText :class="styles.iconSm" />
                            </div>
                            <div :class="styles.exportActions">
                                <Button
                                    variant="outline"
                                    :disabled="!props.canExport"
                                    @click="triggerExport('pdf')"
                                >
                                    <Download :class="styles.iconXs" />
                                    <span>{{ t('Download PDF') }}</span>
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <AnaliticsDetailDialog
            v-model:open="isDetailOpen"
            :detail="activeDetail"
        />
    </div>
</template>
