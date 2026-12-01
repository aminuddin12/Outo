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

const radius = 58;
const circumference = 2 * Math.PI * radius;

const toneCssColor: Record<MainChartTone, string> = {
    'chart-1': 'var(--chart-1)',
    'chart-2': 'var(--chart-2)',
    'chart-3': 'var(--chart-3)',
    'chart-4': 'var(--chart-4)',
    'chart-5': 'var(--chart-5)',
};

const segments = computed(() => {
    const total = totalValue.value;
    let cumulative = 0;

    return props.chart.series.map((item, index) => {
        const fraction = total > 0 ? item.value / total : 0;
        const length = fraction * circumference;
        const offset = -cumulative * circumference;
        cumulative += fraction;

        const exactPercent = fraction * 100;
        const shareLabel = Number(exactPercent.toFixed(1)).toString();

        return {
            ...item,
            index,
            sharePercent: exactPercent,
            shareLabel,
            color: toneCssColor[item.tone] ?? 'var(--chart-1)',
            dashArray: `${length} ${circumference}`,
            dashOffset: offset,
            dotClass: resolveSlotClasses(chartsConfig, {
                tone: item.tone,
                density: props.density,
            }).legendDot,
        };
    });
});

const centerItem = computed(() =>
    activeIndex.value !== null ? segments.value[activeIndex.value] : null,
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
            <Badge variant="outline">{{ $t(props.chart.unit) }}</Badge>
        </CardHeader>

        <CardContent :class="styles.content">
            <div :class="styles.donutWrap">
                <div :class="styles.donutSvgBox">
                    <svg
                        viewBox="0 0 144 144"
                        :class="styles.donutSvg"
                        role="img"
                        :aria-label="$t(props.chart.title)"
                    >
                        <circle
                            cx="72"
                            cy="72"
                            :r="radius"
                            fill="none"
                            stroke="var(--muted)"
                            stroke-width="16"
                        />
                        <circle
                            v-for="segment in segments"
                            :key="segment.label"
                            cx="72"
                            cy="72"
                            :r="radius"
                            fill="none"
                            :stroke="segment.color"
                            :stroke-width="
                                activeIndex === segment.index ? 20 : 16
                            "
                            :stroke-dasharray="segment.dashArray"
                            :stroke-dashoffset="segment.dashOffset"
                            stroke-linecap="butt"
                            @mouseenter="activeIndex = segment.index"
                            @mouseleave="activeIndex = null"
                        />
                    </svg>
                    <div :class="styles.donutCenter">
                        <span :class="styles.donutTotal">
                            {{
                                (
                                    centerItem?.value ?? totalValue
                                ).toLocaleString()
                            }}
                        </span>
                        <span :class="styles.donutUnit">
                            {{ $t(centerItem?.label ?? props.chart.unit) }}
                        </span>
                    </div>
                </div>

                <div :class="styles.legend">
                    <div
                        v-for="segment in segments"
                        :key="segment.label"
                        :class="[
                            styles.legendRow,
                            activeIndex === segment.index
                                ? styles.legendRowActive
                                : '',
                        ]"
                        @mouseenter="activeIndex = segment.index"
                        @mouseleave="activeIndex = null"
                    >
                        <div :class="styles.legendLeft">
                            <span :class="segment.dotClass" />
                            <span>{{ $t(segment.label) }}</span>
                        </div>
                        <span :class="styles.rowValue">
                            {{ segment.shareLabel }}% ({{
                                segment.value.toLocaleString()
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
