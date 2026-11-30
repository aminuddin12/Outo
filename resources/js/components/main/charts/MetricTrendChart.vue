<script setup lang="ts">
import { computed } from 'vue';
import { InfoTooltip } from '@/components/main/tooltip';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import chartsConfig from '@/configs/main/charts.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { MainChartData } from '@/types';

type Props = {
    chart: MainChartData;
    density?: keyof typeof chartsConfig.variants.density;
};

const props = withDefaults(defineProps<Props>(), {
    density: 'comfortable',
});

const styles = computed(() =>
    resolveSlotClasses(chartsConfig, {
        density: props.density,
    }),
);

const maxVal = computed<number>(() =>
    Math.max(...props.chart.series.map((item) => item.value), 1),
);

const points = computed(() => {
    const count = props.chart.series.length;
    const width = 400;
    const height = 140;
    const padX = 20;
    const padY = 16;

    return props.chart.series.map((item, index) => {
        const x =
            count <= 1
                ? width / 2
                : padX + (index / (count - 1)) * (width - padX * 2);
        const y =
            height - padY - (item.value / maxVal.value) * (height - padY * 2);

        return {
            ...item,
            x,
            y,
        };
    });
});

const polylinePoints = computed<string>(() =>
    points.value.map((p) => `${p.x},${p.y}`).join(' '),
);

const areaPoints = computed<string>(() => {
    if (points.value.length === 0) {
        return '';
    }

    const first = points.value[0];
    const last = points.value[points.value.length - 1];

    return `${first.x},134 ${polylinePoints.value} ${last.x},134`;
});

const totalValue = computed<number>(() =>
    props.chart.series.reduce((sum, item) => sum + item.value, 0),
);
</script>

<template>
    <Card :class="styles.card">
        <CardHeader :class="styles.header">
            <div :class="styles.headerText">
                <div :class="styles.headerMeta">
                    <CardTitle>{{ $t(props.chart.title) }}</CardTitle>
                    <InfoTooltip
                        :title="$t(props.chart.title)"
                        :description="$t(props.chart.tooltipText)"
                        :label="
                            $t('About :title', { title: $t(props.chart.title) })
                        "
                    />
                </div>
                <CardDescription>{{
                    $t(props.chart.description)
                }}</CardDescription>
            </div>
            <Badge variant="outline">{{ $t('Trend') }}</Badge>
        </CardHeader>

        <CardContent :class="styles.content">
            <svg
                viewBox="0 0 400 140"
                :class="styles.trendSvg"
                role="img"
                :aria-label="$t(props.chart.title)"
            >
                <polygon
                    v-if="areaPoints"
                    :points="areaPoints"
                    fill="var(--chart-1)"
                    fill-opacity="0.16"
                />
                <polyline
                    v-if="polylinePoints"
                    fill="none"
                    stroke="var(--chart-1)"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    :points="polylinePoints"
                />
                <circle
                    v-for="point in points"
                    :key="point.label"
                    :cx="point.x"
                    :cy="point.y"
                    r="4.5"
                    fill="var(--background)"
                    stroke="var(--chart-1)"
                    stroke-width="2.5"
                />
            </svg>

            <div :class="styles.trendPoints">
                <div
                    v-for="point in props.chart.series"
                    :key="point.label"
                    :class="styles.trendPointItem"
                >
                    <p :class="styles.trendPointLabel">{{ $t(point.label) }}</p>
                    <p :class="styles.trendPointValue">
                        {{ point.value.toLocaleString() }}
                    </p>
                </div>
            </div>
        </CardContent>

        <CardFooter :class="styles.footer">
            <span>{{
                $t('Trend curve across :count items', {
                    count: props.chart.series.length,
                })
            }}</span>
            <span>
                {{ totalValue.toLocaleString() }} {{ $t(props.chart.unit) }}
            </span>
        </CardFooter>
    </Card>
</template>
