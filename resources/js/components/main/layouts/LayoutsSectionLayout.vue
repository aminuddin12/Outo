<script setup lang="ts">
import { computed } from 'vue';
import { MetricBarChart } from '@/components/main/charts';
import { SectionDataTable } from '@/components/main/tables';
import { InfoTooltip } from '@/components/main/tooltip';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import layoutsConfig from '@/configs/main/layouts.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { MainSectionData } from '@/types';

type Props = {
    section: MainSectionData;
    spacing?: keyof typeof layoutsConfig.variants.spacing;
};

const props = withDefaults(defineProps<Props>(), {
    spacing: 'default',
});

const styles = computed(() =>
    resolveSlotClasses(layoutsConfig, {
        spacing: props.spacing,
    }),
);
</script>

<template>
    <section :class="styles.section" aria-label="Layouts management section">
        <div :class="styles.cardsTripleGrid">
            <Card
                v-for="card in props.section.cards"
                :key="card.title"
                :class="styles.featureCard"
            >
                <CardHeader :class="styles.featureHeader">
                    <CardTitle>{{ card.title }}</CardTitle>
                    <Badge variant="secondary">{{ card.badge }}</Badge>
                </CardHeader>
                <CardContent :class="styles.kpiContent">
                    <CardDescription>{{ card.description }}</CardDescription>
                    <div :class="styles.blueprintBar">
                        <span>Slot: header / main / aside</span>
                    </div>
                </CardContent>
            </Card>
        </div>

        <div :class="styles.splitGrid">
            <div :class="styles.splitSecondary">
                <MetricBarChart :chart="props.section.chart" />
            </div>
            <div :class="styles.splitPrimary">
                <SectionDataTable :table="props.section.table" />
            </div>
        </div>

        <div :class="styles.kpiGrid">
            <Card
                v-for="item in props.section.highlights"
                :key="item.title"
                :class="styles.kpiCard"
            >
                <CardHeader :class="styles.kpiHeader">
                    <div :class="styles.kpiTitleGroup">
                        <CardTitle :class="styles.kpiTitle">
                            {{ item.title }}
                        </CardTitle>
                        <InfoTooltip
                            :title="item.tooltipTitle"
                            :description="item.tooltipDescription"
                            :label="`About ${item.title}`"
                        />
                    </div>
                    <Badge variant="outline">{{ item.badge }}</Badge>
                </CardHeader>
                <CardContent :class="styles.kpiContent">
                    <p :class="styles.kpiValue">{{ item.value }}</p>
                    <p :class="styles.kpiChange">{{ item.change }}</p>
                </CardContent>
            </Card>
        </div>
    </section>
</template>
