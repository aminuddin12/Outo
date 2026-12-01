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

const maxVal = computed<number>(() =>
    Math.max(...props.chart.series.map((item) => item.value), 1),
);

const totalValue = computed<number>(() =>
    props.chart.series.reduce((sum, item) => sum + item.value, 0),
);

const columns = computed(() =>
    props.chart.series.map((item) => {
        const heightPct = Math.max(
            4,
            Math.round((item.value / maxVal.value) * 100),
        );
        const fillClass = resolveSlotClasses(chartsConfig, {
            tone: item.tone as MainChartTone,
            density: props.density,
        }).columnBarFill;

        return {
            ...item,
            heightPct: item.value > 0 ? heightPct : 0,
            fillClass,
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
            <Badge variant="outline">{{ $t('Column') }}</Badge>
        </CardHeader>

        <CardContent :class="styles.content">
            <div :class="styles.columnChartGrid">
                <div
                    v-for="item in columns"
                    :key="item.label"
                    :class="styles.columnBarSlot"
                >
                    <span :class="styles.columnBarValue">
                        {{ item.value.toLocaleString() }}
                    </span>
                    <div :class="styles.columnBarTrack">
                        <div
                            :class="item.fillClass"
                            :style="{ height: `${item.heightPct}%` }"
                        />
                    </div>
                    <span
                        :class="styles.columnBarLabel"
                        :title="$t(item.label)"
                    >
                        {{ $t(item.label) }}
                    </span>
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
