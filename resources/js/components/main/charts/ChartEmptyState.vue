<script setup lang="ts">
import { BarChart3 } from '@lucide/vue';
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
import { useI18n } from '@/composables/useI18n';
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

const { t } = useI18n();

const styles = computed(() =>
    resolveSlotClasses(chartsConfig, {
        density: props.density,
    }),
);
</script>

<template>
    <Card :class="styles.card">
        <CardHeader :class="styles.header">
            <div :class="styles.headerText">
                <div :class="styles.headerMeta">
                    <CardTitle>{{ t(props.chart.title) }}</CardTitle>
                    <InfoTooltip
                        :title="t(props.chart.title)"
                        :description="t(props.chart.tooltipText)"
                        :label="`About ${props.chart.title}`"
                    />
                </div>
                <CardDescription>{{
                    t(props.chart.description)
                }}</CardDescription>
            </div>
            <Badge variant="outline">{{ t('Empty') }}</Badge>
        </CardHeader>

        <CardContent :class="styles.content">
            <div :class="styles.emptyBody">
                <div :class="styles.emptyIconWrap">
                    <BarChart3 :class="styles.emptyIcon" />
                </div>
                <p :class="styles.emptyTitle">
                    {{ t('No database data yet') }}
                </p>
                <p :class="styles.emptyMessage">
                    {{
                        t(
                            props.chart.emptyMessage ??
                                'Metrics will populate automatically once database activity is recorded.',
                        )
                    }}
                </p>
            </div>
        </CardContent>

        <CardFooter :class="styles.footer">
            <span>{{ t('Live database binding') }}</span>
            <span>0 {{ props.chart.unit }}</span>
        </CardFooter>
    </Card>
</template>
