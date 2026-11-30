<script setup lang="ts">
import { motion } from 'motion-v';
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

const barClassByTone = (tone: MainChartTone): string =>
    resolveSlotClasses(chartsConfig, {
        tone,
        density: props.density,
    }).bar;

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
            <Badge variant="outline">{{ $t(props.chart.unit) }}</Badge>
        </CardHeader>

        <CardContent :class="styles.content">
            <div
                v-for="(item, index) in props.chart.series"
                :key="item.label"
                :class="styles.row"
            >
                <div :class="styles.rowTop">
                    <span :class="styles.rowLabel">{{ $t(item.label) }}</span>
                    <span :class="styles.rowValue">
                        {{ item.value.toLocaleString() }}
                        {{ $t(props.chart.unit) }}
                    </span>
                </div>
                <div
                    :class="styles.track"
                    role="progressbar"
                    :aria-label="$t(item.label)"
                    :aria-valuenow="item.percentage"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >
                    <motion.div
                        :initial="{ width: '0%' }"
                        :animate="{ width: `${item.percentage}%` }"
                        :transition="{
                            delay: index * 0.06,
                            duration: 0.45,
                            ease: 'easeOut',
                        }"
                        :class="barClassByTone(item.tone)"
                    />
                </div>
            </div>
        </CardContent>

        <CardFooter :class="styles.footer">
            <span>{{ $t('Total tracked volume') }}</span>
            <span>
                {{ totalValue.toLocaleString() }} {{ $t(props.chart.unit) }}
            </span>
        </CardFooter>
    </Card>
</template>
