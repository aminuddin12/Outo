<script setup lang="ts">
import { Filter, RotateCcw } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import type { Component } from 'vue';
import { Badge } from '@/components/ui/badge';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import chartsConfig from '@/configs/main/charts.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { MainChartData, MainChartVariant } from '@/types';
import ChartEmptyState from './ChartEmptyState.vue';
import MetricAreaChart from './MetricAreaChart.vue';
import MetricBarChart from './MetricBarChart.vue';
import MetricColumnChart from './MetricColumnChart.vue';
import MetricComparisonChart from './MetricComparisonChart.vue';
import MetricDonutChart from './MetricDonutChart.vue';
import MetricPieChart from './MetricPieChart.vue';
import MetricRadarChart from './MetricRadarChart.vue';
import MetricTrendChart from './MetricTrendChart.vue';

type SortOrder = 'default' | 'desc' | 'asc' | 'alpha';
type LimitOption = 'all' | '3' | '5' | '8' | '12';

type Props = {
    chart: MainChartData;
    variant?: MainChartVariant;
    density?: keyof typeof chartsConfig.variants.density;
    editing?: boolean;
    allowVariantSwitch?: boolean;
    allowFilter?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    variant: 'bar',
    density: 'comfortable',
    editing: false,
    allowVariantSwitch: true,
    allowFilter: true,
});

const styles = computed(() =>
    resolveSlotClasses(chartsConfig, {
        density: props.density,
    }),
);

const chartComponentMap: Record<MainChartVariant, Component> = {
    bar: MetricBarChart,
    column: MetricColumnChart,
    donut: MetricDonutChart,
    pie: MetricPieChart,
    trend: MetricTrendChart,
    area: MetricAreaChart,
    stacked: MetricComparisonChart,
    radar: MetricRadarChart,
};

const variantOptions: { value: MainChartVariant; label: string }[] = [
    { value: 'bar', label: 'Bar' },
    { value: 'column', label: 'Column' },
    { value: 'donut', label: 'Donut' },
    { value: 'pie', label: 'Pie' },
    { value: 'trend', label: 'Trend' },
    { value: 'area', label: 'Area' },
    { value: 'stacked', label: 'Stacked' },
    { value: 'radar', label: 'Radar' },
];

const { t } = useI18n();

const localVariant = ref<MainChartVariant>(props.variant);
const filterOpen = ref(false);
const searchQuery = ref('');
const sortOrder = ref<SortOrder>('default');
const limitCount = ref<LimitOption>('all');
const hideZero = ref(false);

watch(
    () => props.variant,
    (next) => {
        localVariant.value = next;
    },
);

const hasActiveFilter = computed<boolean>(
    () =>
        searchQuery.value.trim() !== '' ||
        sortOrder.value !== 'default' ||
        limitCount.value !== 'all' ||
        hideZero.value,
);

const resetFilters = (): void => {
    searchQuery.value = '';
    sortOrder.value = 'default';
    limitCount.value = 'all';
    hideZero.value = false;
};

const isEmptyDatabase = computed<boolean>(
    () => props.chart.hasData === false || props.chart.series.length === 0,
);

const baseChart = computed<MainChartData>(() => {
    if (!isEmptyDatabase.value) {
        return {
            ...props.chart,
            title: t(props.chart.title),
            description: t(props.chart.description),
        };
    }

    if (!props.editing) {
        return props.chart;
    }

    return {
        ...props.chart,
        title: t(props.chart.title),
        description: `${t(props.chart.description)} (${t('Dummy Customize Preview')})`,
        hasData: true,
        series: [
            {
                label: t('Sample A'),
                value: 420,
                percentage: 100,
                tone: 'chart-1',
            },
            {
                label: t('Sample B'),
                value: 310,
                percentage: 74,
                tone: 'chart-2',
            },
            {
                label: t('Sample C'),
                value: 220,
                percentage: 52,
                tone: 'chart-3',
            },
            {
                label: t('Sample D'),
                value: 145,
                percentage: 35,
                tone: 'chart-4',
            },
        ],
    };
});

const resolvedChart = computed<MainChartData>(() => {
    const source = baseChart.value;
    if (source.hasData === false && !props.editing) {
        return source;
    }

    let items = [...source.series];
    const q = searchQuery.value.trim().toLowerCase();

    if (q !== '') {
        items = items.filter((item) => t(item.label).toLowerCase().includes(q));
    }

    if (hideZero.value) {
        items = items.filter((item) => item.value > 0);
    }

    if (sortOrder.value === 'desc') {
        items.sort((a, b) => b.value - a.value);
    } else if (sortOrder.value === 'asc') {
        items.sort((a, b) => a.value - b.value);
    } else if (sortOrder.value === 'alpha') {
        items.sort((a, b) => t(a.label).localeCompare(t(b.label)));
    }

    if (limitCount.value !== 'all') {
        items = items.slice(0, Number(limitCount.value));
    }

    const maxVal = Math.max(...items.map((item) => item.value), 1);

    return {
        ...source,
        hasData: items.length > 0,
        series: items.map((item) => ({
            ...item,
            percentage: Math.round((item.value / maxVal) * 100),
        })),
    };
});

const activeComponent = computed<Component>(
    () => chartComponentMap[localVariant.value] ?? MetricBarChart,
);
</script>

<template>
    <div :class="styles.widgetShell">
        <div
            v-if="
                (props.allowVariantSwitch || props.allowFilter) &&
                (!isEmptyDatabase || props.editing)
            "
            :class="styles.widgetToolbar"
        >
            <div :class="styles.widgetToolbarLeft">
                <button
                    v-if="props.allowFilter"
                    type="button"
                    :class="
                        filterOpen || hasActiveFilter
                            ? styles.widgetFilterBtnActive
                            : styles.widgetFilterBtn
                    "
                    @click="filterOpen = !filterOpen"
                >
                    <Filter :class="styles.widgetIconXs" />
                    <span>{{ t('Filter') }}</span>
                    <Badge v-if="hasActiveFilter" variant="secondary">
                        {{ resolvedChart.series.length }}
                    </Badge>
                </button>
                <button
                    v-if="hasActiveFilter"
                    type="button"
                    :class="styles.widgetFilterBtn"
                    @click="resetFilters"
                >
                    <RotateCcw :class="styles.widgetIconXs" />
                    <span>{{ t('Reset') }}</span>
                </button>
            </div>

            <div
                v-if="props.allowVariantSwitch"
                :class="styles.widgetToolbarRight"
            >
                <Select v-model="localVariant">
                    <SelectTrigger :class="styles.widgetSelectTrigger">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="opt in variantOptions"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ t(opt.label) }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <div
            v-if="
                filterOpen &&
                props.allowFilter &&
                (!isEmptyDatabase || props.editing)
            "
            :class="styles.widgetFilterBar"
        >
            <input
                v-model="searchQuery"
                type="text"
                :class="styles.widgetFilterInput"
                :placeholder="t('Filter labels...')"
            />
            <Select v-model="sortOrder">
                <SelectTrigger :class="styles.widgetSelectTrigger">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="default">{{
                        t('Default Order')
                    }}</SelectItem>
                    <SelectItem value="desc">{{
                        t('Highest First')
                    }}</SelectItem>
                    <SelectItem value="asc">{{ t('Lowest First') }}</SelectItem>
                    <SelectItem value="alpha">{{ t('A - Z') }}</SelectItem>
                </SelectContent>
            </Select>
            <Select v-model="limitCount">
                <SelectTrigger :class="styles.widgetSelectTrigger">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">{{ t('All Items') }}</SelectItem>
                    <SelectItem value="3">{{ t('Top 3') }}</SelectItem>
                    <SelectItem value="5">{{ t('Top 5') }}</SelectItem>
                    <SelectItem value="8">{{ t('Top 8') }}</SelectItem>
                    <SelectItem value="12">{{ t('Top 12') }}</SelectItem>
                </SelectContent>
            </Select>
            <button
                type="button"
                :class="
                    hideZero
                        ? styles.widgetFilterBtnActive
                        : styles.widgetFilterBtn
                "
                @click="hideZero = !hideZero"
            >
                <span>{{ t('Non-Zero') }}</span>
            </button>
        </div>

        <ChartEmptyState
            v-if="resolvedChart.hasData === false && !props.editing"
            :chart="resolvedChart"
            :density="props.density"
        />

        <component
            :is="activeComponent"
            v-else
            :chart="resolvedChart"
            :density="props.density"
        />
    </div>
</template>
