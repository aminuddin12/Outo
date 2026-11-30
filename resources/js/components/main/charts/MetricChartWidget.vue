<script setup lang="ts">
import { computed } from 'vue';
import type { Component } from 'vue';
import { useI18n } from '@/composables/useI18n';
import type chartsConfig from '@/configs/main/charts.json';
import type { MainChartData, MainChartVariant } from '@/types';
import ChartEmptyState from './ChartEmptyState.vue';
import MetricBarChart from './MetricBarChart.vue';
import MetricComparisonChart from './MetricComparisonChart.vue';
import MetricDonutChart from './MetricDonutChart.vue';
import MetricTrendChart from './MetricTrendChart.vue';

type Props = {
    chart: MainChartData;
    variant?: MainChartVariant;
    density?: keyof typeof chartsConfig.variants.density;
    editing?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    variant: 'bar',
    density: 'comfortable',
    editing: false,
});

const chartComponentMap: Record<MainChartVariant, Component> = {
    bar: MetricBarChart,
    donut: MetricDonutChart,
    trend: MetricTrendChart,
    stacked: MetricComparisonChart,
};

const { t } = useI18n();

const isEmptyDatabase = computed<boolean>(
    () => props.chart.hasData === false || props.chart.series.length === 0,
);

const resolvedChart = computed<MainChartData>(() => {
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
                percentage: 85,
                tone: 'chart-1',
            },
            {
                label: t('Sample B'),
                value: 310,
                percentage: 64,
                tone: 'chart-2',
            },
            {
                label: t('Sample C'),
                value: 220,
                percentage: 45,
                tone: 'chart-3',
            },
            {
                label: t('Sample D'),
                value: 145,
                percentage: 30,
                tone: 'chart-4',
            },
        ],
    };
});

const activeComponent = computed<Component>(
    () => chartComponentMap[props.variant] ?? MetricBarChart,
);
</script>

<template>
    <ChartEmptyState
        v-if="isEmptyDatabase && !props.editing"
        :chart="props.chart"
        :density="props.density"
    />

    <component
        :is="activeComponent"
        v-else
        :chart="resolvedChart"
        :density="props.density"
    />
</template>
