<script setup lang="ts">
import { computed, ref } from 'vue';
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

const activeIndex = ref<number | null>(null);

const totalValue = computed<number>(() =>
    props.chart.series.reduce((sum, item) => sum + item.value, 0),
);

const toneCssColor: Record<MainChartTone, string> = {
    'chart-1': 'var(--chart-1)',
    'chart-2': 'var(--chart-2)',
    'chart-3': 'var(--chart-3)',
    'chart-4': 'var(--chart-4)',
    'chart-5': 'var(--chart-5)',
};

const describeSlice = (
    cx: number,
    cy: number,
    r: number,
    startAngle: number,
    endAngle: number,
): string => {
    const startRad = ((startAngle - 90) * Math.PI) / 180;
    const endRad = ((endAngle - 90) * Math.PI) / 180;
    const x1 = cx + r * Math.cos(startRad);
    const y1 = cy + r * Math.sin(startRad);
    const x2 = cx + r * Math.cos(endRad);
    const y2 = cy + r * Math.sin(endRad);
    const largeArc = endAngle - startAngle > 180 ? 1 : 0;

    return `M ${cx} ${cy} L ${x1} ${y1} A ${r} ${r} 0 ${largeArc} 1 ${x2} ${y2} Z`;
};

const slices = computed(() => {
    const total = totalValue.value;
    let currentAngle = 0;

    return props.chart.series.map((item, index) => {
        const fraction = total > 0 ? item.value / total : 0;
        const sweep = fraction * 360;
        const startAngle = currentAngle;
        const endAngle = currentAngle + sweep;
        currentAngle = endAngle;

        const exactPercent = fraction * 100;
        const shareLabel = Number(exactPercent.toFixed(1)).toString();
        const isFullCircle = sweep >= 359.99;

        return {
            ...item,
            index,
            shareLabel,
            isFullCircle,
            path: isFullCircle
                ? ''
                : describeSlice(72, 72, 64, startAngle, endAngle),
            color: toneCssColor[item.tone] ?? 'var(--chart-1)',
            dotClass: resolveSlotClasses(chartsConfig, {
                tone: item.tone,
                density: props.density,
            }).legendDot,
        };
    });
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
            <Badge variant="outline">{{ $t('Pie') }}</Badge>
        </CardHeader>

        <CardContent :class="styles.content">
            <div :class="styles.donutWrap">
                <div :class="styles.donutSvgBox">
                    <svg
                        viewBox="0 0 144 144"
                        :class="styles.pieSvg"
                        role="img"
                        :aria-label="$t(props.chart.title)"
                    >
                        <circle
                            v-if="totalValue === 0"
                            cx="72"
                            cy="72"
                            r="64"
                            fill="var(--muted)"
                        />
                        <template v-for="slice in slices" :key="slice.label">
                            <circle
                                v-if="slice.isFullCircle"
                                cx="72"
                                cy="72"
                                r="64"
                                :fill="slice.color"
                                @mouseenter="activeIndex = slice.index"
                                @mouseleave="activeIndex = null"
                            />
                            <path
                                v-else-if="slice.value > 0"
                                :d="slice.path"
                                :fill="slice.color"
                                stroke="var(--card)"
                                stroke-width="1.5"
                                :opacity="
                                    activeIndex === null ||
                                    activeIndex === slice.index
                                        ? 1
                                        : 0.55
                                "
                                @mouseenter="activeIndex = slice.index"
                                @mouseleave="activeIndex = null"
                            />
                        </template>
                    </svg>
                </div>

                <div :class="styles.legend">
                    <div
                        v-for="slice in slices"
                        :key="slice.label"
                        :class="[
                            styles.legendRow,
                            activeIndex === slice.index
                                ? styles.legendRowActive
                                : '',
                        ]"
                        @mouseenter="activeIndex = slice.index"
                        @mouseleave="activeIndex = null"
                    >
                        <div :class="styles.legendLeft">
                            <span :class="slice.dotClass" />
                            <span>{{ $t(slice.label) }}</span>
                        </div>
                        <span :class="styles.rowValue">
                            {{ slice.shareLabel }}% ({{
                                slice.value.toLocaleString()
                            }})
                        </span>
                    </div>
                </div>
            </div>
        </CardContent>

        <CardFooter :class="styles.footer">
            <span>{{ $t('Segment distribution') }}</span>
            <span>
                {{ totalValue.toLocaleString() }} {{ $t(props.chart.unit) }}
            </span>
        </CardFooter>
    </Card>
</template>
