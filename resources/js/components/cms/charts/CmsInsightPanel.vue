<script setup lang="ts">
import {
    Activity,
    BarChart3,
    FileText,
    Globe,
    Layers,
    PieChart,
    TrendingUp,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { MetricChartWidget } from '@/components/main/charts';
import { Badge } from '@/components/ui/badge';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import analyticsConfig from '@/configs/cms/analytics.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    CmsPageInsightsData,
    MainChartData,
    MainChartTone,
    MainChartVariant,
} from '@/types';

type MetricKey =
    | 'views'
    | 'events_count'
    | 'avg_duration_ms'
    | 'sections_count'
    | 'locales_count';

type Props = {
    insights?: CmsPageInsightsData;
};

const props = withDefaults(defineProps<Props>(), {
    insights: () => ({
        perPage: [],
        statusDistribution: {
            published: 0,
            need_review: 0,
            draft: 0,
            deleted: 0,
        },
        totalViews: 0,
    }),
});

const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(analyticsConfig));

const chartStyle = ref<MainChartVariant>('bar');
const secondaryChartStyle = ref<MainChartVariant>('donut');
const activeMetric = ref<MetricKey>('views');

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

const tones: MainChartTone[] = [
    'chart-1',
    'chart-2',
    'chart-3',
    'chart-4',
    'chart-5',
];

const primaryChartData = computed<MainChartData>(() => {
    const rows = [...(props.insights.perPage ?? [])]
        .sort(
            (a, b) =>
                Number(b[activeMetric.value]) - Number(a[activeMetric.value]),
        )
        .slice(0, 8);
    const maxVal = Math.max(
        ...rows.map((r) => Number(r[activeMetric.value] ?? 0)),
        1,
    );

    return {
        title: t('Page Report Metrics'),
        description: t('Live database breakdown per public page'),
        unit: activeMetric.value === 'avg_duration_ms' ? 'ms' : '',
        tooltipText: t('Switch chart styles and metrics without rebuilding'),
        hasData: rows.length > 0,
        series: rows.map((row, index) => ({
            label: row.title || `/${row.slug}`,
            value: Number(row[activeMetric.value] ?? 0),
            percentage: Math.round(
                (Number(row[activeMetric.value] ?? 0) / maxVal) * 100,
            ),
            tone: tones[index % tones.length],
        })),
    };
});

const statusChartData = computed<MainChartData>(() => {
    const dist = props.insights.statusDistribution;
    const total = Math.max(
        dist.published + dist.need_review + dist.draft + dist.deleted,
        1,
    );

    return {
        title: t('Publishing Pipeline'),
        description: t(
            'Distribution across published, review, draft, and deleted pages',
        ),
        unit: t('pages'),
        tooltipText: t('Live status distribution across public_pages'),
        hasData: total > 0,
        series: [
            {
                label: t('Published'),
                value: dist.published,
                percentage: Math.round((dist.published / total) * 100),
                tone: 'chart-1',
            },
            {
                label: t('Need Review'),
                value: dist.need_review,
                percentage: Math.round((dist.need_review / total) * 100),
                tone: 'chart-2',
            },
            {
                label: t('Draft'),
                value: dist.draft,
                percentage: Math.round((dist.draft / total) * 100),
                tone: 'chart-3',
            },
            {
                label: t('Deleted'),
                value: dist.deleted,
                percentage: Math.round((dist.deleted / total) * 100),
                tone: 'chart-4',
            },
        ],
    };
});
</script>

<template>
    <div :class="styles.panel">
        <div :class="styles.headerBar">
            <div :class="styles.headerInfo">
                <div :class="styles.headerTitle">
                    {{ t('Page Insights & Reports') }}
                </div>
                <div :class="styles.headerDesc">
                    {{
                        t(
                            'Inspect real views, section coverage, locale completeness, and engagement per page.',
                        )
                    }}
                </div>
            </div>

            <div :class="styles.controlsRow">
                <Select v-model="activeMetric">
                    <SelectTrigger :class="styles.selectTriggerSm">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="views">
                            {{ t('Page Views') }}
                        </SelectItem>
                        <SelectItem value="events_count">
                            {{ t('Behavior Events') }}
                        </SelectItem>
                        <SelectItem value="avg_duration_ms">
                            {{ t('Avg Duration (ms)') }}
                        </SelectItem>
                        <SelectItem value="sections_count">
                            {{ t('Sections Count') }}
                        </SelectItem>
                        <SelectItem value="locales_count">
                            {{ t('Languages Count') }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <div :class="styles.switcherGroup">
                    <button
                        v-for="item in chartVariants"
                        :key="item.value"
                        type="button"
                        :class="
                            chartStyle === item.value
                                ? styles.switchBtnActive
                                : styles.switchBtnIdle
                        "
                        @click="chartStyle = item.value"
                    >
                        <BarChart3
                            v-if="item.value === 'bar'"
                            :class="styles.iconXs"
                        />
                        <PieChart
                            v-else-if="item.value === 'donut'"
                            :class="styles.iconXs"
                        />
                        <TrendingUp
                            v-else-if="item.value === 'trend'"
                            :class="styles.iconXs"
                        />
                        <Layers v-else :class="styles.iconXs" />
                        <span>{{ t(item.label) }}</span>
                    </button>
                </div>
            </div>
        </div>

        <div :class="styles.gridFour">
            <div :class="styles.metricCard">
                <div :class="styles.metricHeader">
                    <span :class="styles.metricLabel">{{
                        t('Total Views')
                    }}</span>
                    <Activity :class="styles.metricIcon" />
                </div>
                <div :class="styles.metricValue">
                    {{ props.insights.totalViews }}
                </div>
                <div :class="styles.metricSub">
                    {{ t('Recorded in visit telemetry') }}
                </div>
            </div>
            <div :class="styles.metricCard">
                <div :class="styles.metricHeader">
                    <span :class="styles.metricLabel">{{
                        t('Published')
                    }}</span>
                    <FileText :class="styles.metricIcon" />
                </div>
                <div :class="styles.metricValue">
                    {{ props.insights.statusDistribution.published }}
                </div>
                <div :class="styles.metricSub">
                    {{ t('Live public pages') }}
                </div>
            </div>
            <div :class="styles.metricCard">
                <div :class="styles.metricHeader">
                    <span :class="styles.metricLabel">{{
                        t('Need Review')
                    }}</span>
                    <Layers :class="styles.metricIcon" />
                </div>
                <div :class="styles.metricValue">
                    {{ props.insights.statusDistribution.need_review }}
                </div>
                <div :class="styles.metricSub">
                    {{ t('Awaiting editorial sign-off') }}
                </div>
            </div>
            <div :class="styles.metricCard">
                <div :class="styles.metricHeader">
                    <span :class="styles.metricLabel">{{
                        t('Draft & Deleted')
                    }}</span>
                    <Globe :class="styles.metricIcon" />
                </div>
                <div :class="styles.metricValue">
                    {{
                        props.insights.statusDistribution.draft +
                        props.insights.statusDistribution.deleted
                    }}
                </div>
                <div :class="styles.metricSub">
                    {{ t('Unpublished or archived') }}
                </div>
            </div>
        </div>

        <div :class="styles.gridTwo">
            <MetricChartWidget
                :chart="primaryChartData"
                :variant="chartStyle"
            />
            <div :class="styles.cardPanel">
                <div :class="styles.cardHeaderRow">
                    <span :class="styles.cardTitle">
                        {{ t('Pipeline Style Switcher') }}
                    </span>
                    <div :class="styles.switcherGroup">
                        <button
                            v-for="item in chartVariants"
                            :key="item.value"
                            type="button"
                            :class="
                                secondaryChartStyle === item.value
                                    ? styles.switchBtnActive
                                    : styles.switchBtnIdle
                            "
                            @click="secondaryChartStyle = item.value"
                        >
                            <span>{{ t(item.label) }}</span>
                        </button>
                    </div>
                </div>
                <MetricChartWidget
                    :chart="statusChartData"
                    :variant="secondaryChartStyle"
                />
            </div>
        </div>

        <div :class="styles.tableCard">
            <div :class="styles.tableScroll">
                <table :class="styles.table">
                    <thead :class="styles.thead">
                        <tr>
                            <th :class="styles.th">{{ t('Page') }}</th>
                            <th :class="styles.th">{{ t('Status') }}</th>
                            <th :class="styles.th">{{ t('Views') }}</th>
                            <th :class="styles.th">{{ t('Events') }}</th>
                            <th :class="styles.th">{{ t('Avg Scroll') }}</th>
                            <th :class="styles.th">{{ t('Avg Duration') }}</th>
                            <th :class="styles.th">{{ t('Sections') }}</th>
                            <th :class="styles.th">{{ t('Languages') }}</th>
                        </tr>
                    </thead>
                    <tbody :class="styles.tbody">
                        <tr
                            v-for="row in props.insights.perPage"
                            :key="row.id"
                            :class="styles.tr"
                        >
                            <td :class="styles.td">
                                {{ row.title }} (/{{ row.slug }})
                            </td>
                            <td :class="styles.td">
                                <Badge variant="outline">
                                    {{ row.status }}
                                </Badge>
                            </td>
                            <td :class="styles.td">{{ row.views }}</td>
                            <td :class="styles.td">{{ row.events_count }}</td>
                            <td :class="styles.td">
                                {{ row.avg_scroll_depth }}%
                            </td>
                            <td :class="styles.td">
                                {{ row.avg_duration_ms }} ms
                            </td>
                            <td :class="styles.td">{{ row.sections_count }}</td>
                            <td :class="styles.td">{{ row.locales_count }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
