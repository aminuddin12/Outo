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
    Math.max(
        props.chart.series.reduce((sum, item) => sum + item.value, 0),
        1,
    ),
);

const toneClasses = (tone: MainChartTone) =>
    resolveSlotClasses(chartsConfig, {
        tone,
        density: props.density,
    });

const segments = computed(() =>
    props.chart.series.map((item) => {
        const share = Math.round((item.value / totalValue.value) * 100);
        const resolved = toneClasses(item.tone);

        return {
            ...item,
            share,
            segmentClass: resolved.stackedSegment,
            dotClass: resolved.legendDot,
        };
    }),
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
            <Badge variant="outline">{{ $t('Stacked') }}</Badge>
        </CardHeader>

        <CardContent :class="styles.content">
            <div
                :class="styles.stackedTrack"
                role="img"
                :aria-label="$t(props.chart.title)"
            >
                <div
                    v-for="segment in segments"
                    :key="segment.label"
                    :class="segment.segmentClass"
                    :style="{ width: `${segment.share}%` }"
                />
            </div>

            <div :class="styles.stackedList">
                <div
                    v-for="segment in segments"
                    :key="segment.label"
                    :class="styles.legendRow"
                >
                    <div :class="styles.legendLeft">
                        <span :class="segment.dotClass" />
                        <span>{{ $t(segment.label) }}</span>
                    </div>
                    <span :class="styles.rowValue">
                        {{ segment.value.toLocaleString() }} ({{
                            segment.share
                        }}%)
                    </span>
                </div>
            </div>
        </CardContent>

        <CardFooter :class="styles.footer">
            <span>{{ $t('Proportional share') }}</span>
            <span>
                {{ totalValue.toLocaleString() }} {{ $t(props.chart.unit) }}
            </span>
        </CardFooter>
    </Card>
</template>
