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

const totalValue = computed<number>(() =>
    props.chart.series.reduce((sum, item) => sum + item.value, 0),
);

const points = computed(() => {
    const count = props.chart.series.length;
    const width = 400;
    const height = 140;
    const padX = 16;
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

const smoothPath = computed<string>(() => {
    const pts = points.value;
    if (pts.length === 0) {
        return '';
    }
    if (pts.length === 1) {
        return `M ${pts[0].x} ${pts[0].y}`;
    }

    let d = `M ${pts[0].x} ${pts[0].y}`;
    for (let i = 0; i < pts.length - 1; i++) {
        const p0 = pts[i];
        const p1 = pts[i + 1];
        const midX = (p0.x + p1.x) / 2;
        d += ` C ${midX} ${p0.y}, ${midX} ${p1.y}, ${p1.x} ${p1.y}`;
    }

    return d;
});

const areaFillPath = computed<string>(() => {
    const pts = points.value;
    if (pts.length === 0 || !smoothPath.value) {
        return '';
    }

    const first = pts[0];
    const last = pts[pts.length - 1];

    return `${smoothPath.value} L ${last.x} 134 L ${first.x} 134 Z`;
});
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
            <Badge variant="outline">{{ $t('Area') }}</Badge>
        </CardHeader>

        <CardContent :class="styles.content">
            <svg
                viewBox="0 0 400 140"
                :class="styles.trendSvg"
                role="img"
                :aria-label="$t(props.chart.title)"
            >
                <line
                    x1="16"
                    y1="124"
                    x2="384"
                    y2="124"
                    stroke="var(--border)"
                    stroke-dasharray="3 3"
                />
                <line
                    x1="16"
                    y1="72"
                    x2="384"
                    y2="72"
                    stroke="var(--border)"
                    stroke-dasharray="3 3"
                />
                <path
                    v-if="areaFillPath"
                    :d="areaFillPath"
                    fill="var(--chart-2)"
                    fill-opacity="0.24"
                />
                <path
                    v-if="smoothPath"
                    :d="smoothPath"
                    fill="none"
                    stroke="var(--chart-2)"
                    stroke-width="2.75"
                    stroke-linecap="round"
                />
                <circle
                    v-for="point in points"
                    :key="point.label"
                    :cx="point.x"
                    :cy="point.y"
                    r="4"
                    fill="var(--background)"
                    stroke="var(--chart-2)"
                    stroke-width="2.2"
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
                $t('Smoothed area across :count items', {
                    count: props.chart.series.length,
                })
            }}</span>
            <span>
                {{ totalValue.toLocaleString() }} {{ $t(props.chart.unit) }}
            </span>
        </CardFooter>
    </Card>
</template>
