<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    Activity,
    BarChart3,
    Filter,
    Globe,
    PieChart,
    RotateCcw,
    ShieldAlert,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { MetricChartWidget } from '@/components/main/charts';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';
import overviewConfig from '@/configs/analitics/overview.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { AnaliticsOverviewPayload, MainChartVariant } from '@/types';

type ChartMode = 'auto' | MainChartVariant;

type Props = {
    overviewData: AnaliticsOverviewPayload;
};

const props = defineProps<Props>();

const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(overviewConfig));

const chartMode = ref<ChartMode>('auto');
const fromDate = ref('');
const toDate = ref('');

const modeOptions: { value: ChartMode; label: string }[] = [
    { value: 'auto', label: 'Varied' },
    { value: 'bar', label: 'Bar' },
    { value: 'column', label: 'Column' },
    { value: 'donut', label: 'Donut' },
    { value: 'pie', label: 'Pie' },
    { value: 'trend', label: 'Trend' },
    { value: 'area', label: 'Area' },
    { value: 'stacked', label: 'Stacked' },
    { value: 'radar', label: 'Radar' },
];

const resolveVariant = (preferred: MainChartVariant): MainChartVariant =>
    chartMode.value === 'auto' ? preferred : chartMode.value;

const applyDateFilter = (): void => {
    router.get(
        '/analitics/overview',
        {
            from_date: fromDate.value || undefined,
            to_date: toDate.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            only: ['kpis', 'overviewData'],
        },
    );
};

const resetDateFilter = (): void => {
    fromDate.value = '';
    toDate.value = '';
    applyDateFilter();
};
</script>

<template>
    <div :class="styles.stack">
        <div :class="styles.controlsCard">
            <div :class="styles.controlsLeft">
                <div :class="styles.fieldGroup">
                    <Label :class="styles.fieldLabel">{{
                        t('From Date')
                    }}</Label>
                    <Input
                        v-model="fromDate"
                        type="date"
                        :class="styles.dateInput"
                    />
                </div>
                <div :class="styles.fieldGroup">
                    <Label :class="styles.fieldLabel">{{ t('To Date') }}</Label>
                    <Input
                        v-model="toDate"
                        type="date"
                        :class="styles.dateInput"
                    />
                </div>
                <Button variant="outline" size="sm" @click="applyDateFilter">
                    <Filter :class="styles.iconXs" />
                    <span>{{ t('Apply Filter') }}</span>
                </Button>
                <Button
                    v-if="fromDate || toDate"
                    variant="ghost"
                    size="sm"
                    @click="resetDateFilter"
                >
                    <RotateCcw :class="styles.iconXs" />
                    <span>{{ t('Reset') }}</span>
                </Button>
            </div>

            <div :class="styles.controlsRight">
                <div :class="styles.switcherGroup">
                    <button
                        v-for="mode in modeOptions"
                        :key="mode.value"
                        type="button"
                        :class="
                            chartMode === mode.value
                                ? styles.switchBtnActive
                                : styles.switchBtnIdle
                        "
                        @click="chartMode = mode.value"
                    >
                        <PieChart
                            v-if="mode.value === 'donut'"
                            :class="styles.iconXs"
                        />
                        <BarChart3
                            v-else-if="mode.value === 'bar'"
                            :class="styles.iconXs"
                        />
                        <Activity
                            v-else-if="mode.value === 'trend'"
                            :class="styles.iconXs"
                        />
                        <span>{{ t(mode.label) }}</span>
                    </button>
                </div>
            </div>
        </div>

        <div :class="styles.summaryStrip">
            <div :class="styles.badgeRow">
                <Badge variant="secondary">
                    {{ t('Registered Accounts') }}:
                    {{ props.overviewData.summaryStats.registeredUsersTotal }}
                </Badge>
                <Badge variant="outline">
                    {{ t('Total Behavior Events') }}:
                    {{ props.overviewData.summaryStats.totalEvents }}
                </Badge>
                <Badge variant="outline">
                    {{ t('GPS Verified Records') }}:
                    {{ props.overviewData.summaryStats.gpsVerifiedCount }}
                </Badge>
                <Badge variant="outline">
                    {{ t('CMS API Avg Latency') }}:
                    {{ props.overviewData.summaryStats.cmsApiAvgLatencyMs }} ms
                </Badge>
            </div>

            <div :class="styles.quickLinks">
                <Link href="/analitics/cms-reports">
                    <Button variant="outline" size="sm">
                        <BarChart3 :class="styles.iconXs" />
                        <span>{{ t('CMS reports') }}</span>
                    </Button>
                </Link>
                <Link href="/analitics/system-reports">
                    <Button variant="outline" size="sm">
                        <ShieldAlert :class="styles.iconXs" />
                        <span>{{ t('System reports') }}</span>
                    </Button>
                </Link>
                <Link href="/analitics/tracking-records">
                    <Button variant="outline" size="sm">
                        <Globe :class="styles.iconXs" />
                        <span>{{ t('Tracking records') }}</span>
                    </Button>
                </Link>
            </div>
        </div>

        <section :class="styles.sectionBlock">
            <div :class="styles.sectionHeader">
                <h2 :class="styles.sectionTitle">
                    {{ t('Traffic Trend & Audience Segmentation') }}
                </h2>
                <span :class="styles.sectionDesc">
                    {{
                        t(
                            'Real human visits, bot filtering, registered vs guest visitors, and active languages.',
                        )
                    }}
                </span>
            </div>

            <div :class="styles.chartGrid">
                <MetricChartWidget
                    :chart="props.overviewData.charts.trafficTrend"
                    :variant="resolveVariant('area')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.visitorAuthSplit"
                    :variant="resolveVariant('donut')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.realVisitsVsBots"
                    :variant="resolveVariant('pie')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.languages"
                    :variant="resolveVariant('radar')"
                />
            </div>
        </section>

        <section :class="styles.sectionBlock">
            <div :class="styles.sectionHeader">
                <h2 :class="styles.sectionTitle">
                    {{ t('Access Locations, Devices & Platforms') }}
                </h2>
                <span :class="styles.sectionDesc">
                    {{
                        t(
                            'Geographic access hotspots, GPS precision sources, device types, browsers, and OS metrics.',
                        )
                    }}
                </span>
            </div>

            <div :class="styles.chartGrid">
                <MetricChartWidget
                    :chart="props.overviewData.charts.accessLocations"
                    :variant="resolveVariant('bar')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.geoPrecision"
                    :variant="resolveVariant('pie')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.devices"
                    :variant="resolveVariant('donut')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.browsers"
                    :variant="resolveVariant('column')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.operatingSystems"
                    :variant="resolveVariant('stacked')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.behaviorActions"
                    :variant="resolveVariant('radar')"
                />
            </div>
        </section>

        <section :class="styles.sectionBlock">
            <div :class="styles.sectionHeader">
                <h2 :class="styles.sectionTitle">
                    {{ t('Page Performance, Duration & CMS API Telemetry') }}
                </h2>
                <span :class="styles.sectionDesc">
                    {{
                        t(
                            'Per-page visit volume, average dwell duration, scroll depth, CMS API endpoints, and system health.',
                        )
                    }}
                </span>
            </div>

            <div :class="styles.chartGrid">
                <MetricChartWidget
                    :chart="props.overviewData.charts.pagePerformanceViews"
                    :variant="resolveVariant('column')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.averageDurationPerPage"
                    :variant="resolveVariant('trend')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.pagePerformanceScroll"
                    :variant="resolveVariant('area')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.cmsApiEndpoints"
                    :variant="resolveVariant('bar')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.cmsApiMethods"
                    :variant="resolveVariant('donut')"
                />
                <MetricChartWidget
                    :chart="props.overviewData.charts.systemHealth"
                    :variant="resolveVariant('stacked')"
                />
            </div>
        </section>
    </div>
</template>
