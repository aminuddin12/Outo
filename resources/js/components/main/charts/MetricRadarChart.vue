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
import type { MainChartData, MainChartTone } from '@/types';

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

const totalValue = computed<number>(() =>
    props.chart.series.reduce((sum, item) => sum + item.value, 0),
);

const maxVal = computed<number>(() =>
    Math.max(...props.chart.series.map((item) => item.value), 1),
);

const cx = 90;
const cy = 90;
const maxRadius = 64;

const radarPoints = computed(() => {
    const items = props.chart.series;
    const count = Math.max(items.length, 3);

    return items.map((item, idx) => {
        const angle = (Math.PI * 2 * idx) / count - Math.PI / 2;
        const r = (item.value / maxVal.value) * maxRadius;
        const axisX = cx + Math.cos(angle) * maxRadius;
        const axisY = cy + Math.sin(angle) * maxRadius;
        const px = cx + Math.cos(angle) * r;
        const py = cy + Math.sin(angle) * r;

        return {
            ...item,
            axisX,
            axisY,
            px,
            py,
            dotClass: resolveSlotClasses(chartsConfig, {
                tone: item.tone as MainChartTone,
                density: props.density,
            }).legendDot,
        };
    });
});

const polygonPoints = computed<string>(() =>
    radarPoints.value.map((p) => `${p.px},${p.py}`).join(' '),
);

const rings = [0.25, 0.5, 0.75, 1];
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
            <Badge variant="outline">{{ $t('Radar') }}</Badge>
        </CardHeader>

        <CardContent :class="styles.content">
            <div :class="styles.radarWrap">
                <svg
                    viewBox="0 0 180 180"
                    :class="styles.radarSvg"
                    role="img"
                    :aria-label="$t(props.chart.title)"
                >
                    <circle
                        v-for="ring in rings"
                        :key="ring"
                        :cx="cx"
                        :cy="cy"
                        :r="maxRadius * ring"
                        fill="none"
                        stroke="var(--border)"
                        stroke-width="0.75"
                    />
                    <line
                        v-for="pt in radarPoints"
                        :key="`axis-${pt.label}`"
                        :x1="cx"
                        :y1="cy"
                        :x2="pt.axisX"
                        :y2="pt.axisY"
                        stroke="var(--border)"
                        stroke-width="0.75"
                    />
                    <polygon
                        v-if="radarPoints.length >= 3"
                        :points="polygonPoints"
                        fill="var(--chart-3)"
                        fill-opacity="0.28"
                        stroke="var(--chart-3)"
                        stroke-width="2"
                    />
                    <circle
                        v-for="pt in radarPoints"
                        :key="`pt-${pt.label}`"
                        :cx="pt.px"
                        :cy="pt.py"
                        r="3.5"
                        fill="var(--chart-3)"
                        stroke="var(--background)"
                        stroke-width="1.5"
                    />
                </svg>

                <div :class="styles.legend">
                    <div
                        v-for="pt in radarPoints"
                        :key="pt.label"
                        :class="styles.legendRow"
                    >
                        <div :class="styles.legendLeft">
                            <span :class="pt.dotClass" />
                            <span>{{ $t(pt.label) }}</span>
                        </div>
                        <span :class="styles.rowValue">
                            {{ pt.value.toLocaleString() }}
                        </span>
                    </div>
                </div>
            </div>
        </CardContent>

        <CardFooter :class="styles.footer">
            <span>{{ $t('Radial distribution') }}</span>
            <span>
                {{ totalValue.toLocaleString() }} {{ $t(props.chart.unit) }}
            </span>
        </CardFooter>
    </Card>
</template>
