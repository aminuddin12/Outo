<script setup lang="ts">
import {
    Head,
    resetLayoutProps,
    router,
    setLayoutProps,
    usePage,
    usePoll,
} from '@inertiajs/vue3';
import { RefreshCw } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watchEffect } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import workspaceConfig from '@/configs/analitics/workspace.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import { analiticsSectionLayouts } from '@/pages/analitics';
import type {
    AnaliticsKpiCard,
    AnaliticsOverviewPayload,
    AnaliticsSectionMeta,
    CmsReportsPayload,
    SystemReportsPayload,
    TrackingRecordsPayload,
} from '@/types';

type Props = {
    section: AnaliticsSectionMeta;
    kpis: AnaliticsKpiCard[];
    overviewData?: AnaliticsOverviewPayload | null;
    cmsReports?: CmsReportsPayload | null;
    systemReports?: SystemReportsPayload | null;
    trackingRecords?: TrackingRecordsPayload | null;
};

const props = withDefaults(defineProps<Props>(), {
    overviewData: null,
    cmsReports: null,
    systemReports: null,
    trackingRecords: null,
});

const page = usePage();
const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(workspaceConfig));
const isRefreshing = ref(false);

const { start, stop } = usePoll(
    15000,
    {
        only: [
            'kpis',
            'overviewData',
            'cmsReports',
            'systemReports',
            'trackingRecords',
        ],
    },
    {
        autoStart: true,
        keepAlive: false,
    },
);

const isLivePolling = ref(true);

const togglePolling = (): void => {
    if (isLivePolling.value) {
        stop();
        isLivePolling.value = false;
    } else {
        start();
        isLivePolling.value = true;
    }
};

const refreshNow = (): void => {
    isRefreshing.value = true;
    router.reload({
        only: [
            'kpis',
            'overviewData',
            'cmsReports',
            'systemReports',
            'trackingRecords',
        ],
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

const authRoles = computed<string[]>(
    () =>
        (
            page.props.auth as {
                roles?: string[];
            } | null
        )?.roles ?? [],
);

const authPermissions = computed<string[]>(
    () =>
        (
            page.props.auth as {
                permissions?: string[];
            } | null
        )?.permissions ?? [],
);

const canExport = computed<boolean>(
    () =>
        authRoles.value.includes('superadmin') ||
        authRoles.value.includes('admin') ||
        authPermissions.value.includes('analytics.export'),
);

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: t('Analitics'), href: '/analitics/overview' },
            { title: t(props.section.title), href: props.section.href },
        ],
    });
});

onBeforeUnmount(() => {
    stop();
    resetLayoutProps();
});

const activeLayoutComponent = computed(
    () =>
        analiticsSectionLayouts[props.section.slug] ??
        analiticsSectionLayouts.overview,
);

const emptyChart = {
    title: '',
    description: '',
    unit: '',
    tooltipText: '',
    hasData: false,
    series: [],
};

const activeLayoutProps = computed(() => {
    if (props.section.slug === 'overview') {
        return {
            overviewData: props.overviewData ?? {
                kpis: [],
                summaryStats: {
                    totalVisits: 0,
                    realHumanVisits: 0,
                    botVisits: 0,
                    blockedVisits: 0,
                    registeredRecords: 0,
                    guestRecords: 0,
                    registeredUsersTotal: 0,
                    authLoginsTotal: 0,
                    avgDurationMs: 0,
                    avgScrollDepth: 0,
                    cmsApiTotal: 0,
                    cmsApiAvgLatencyMs: 0,
                    gpsVerifiedCount: 0,
                    totalEvents: 0,
                },
                charts: {
                    trafficTrend: emptyChart,
                    visitorAuthSplit: emptyChart,
                    realVisitsVsBots: emptyChart,
                    accessLocations: emptyChart,
                    geoPrecision: emptyChart,
                    devices: emptyChart,
                    browsers: emptyChart,
                    operatingSystems: emptyChart,
                    pagePerformanceViews: emptyChart,
                    averageDurationPerPage: emptyChart,
                    pagePerformanceScroll: emptyChart,
                    behaviorActions: emptyChart,
                    cmsApiEndpoints: emptyChart,
                    cmsApiMethods: emptyChart,
                    languages: emptyChart,
                    systemHealth: emptyChart,
                },
                generatedAt: '',
            },
        };
    }

    if (props.section.slug === 'system-reports' && props.systemReports) {
        return {
            reportData: props.systemReports,
            canExport: canExport.value,
        };
    }

    if (props.section.slug === 'tracking-records' && props.trackingRecords) {
        return {
            reportData: props.trackingRecords,
            canExport: canExport.value,
        };
    }

    return {
        reportData: props.cmsReports ?? {
            kpis: [],
            allReports: [],
            pagesReports: [],
            availableSlugs: [],
            generatedAt: '',
        },
        canExport: canExport.value,
    };
});
</script>

<template>
    <div :class="styles.root">
        <Head :title="`${t('Analitics')} - ${t(props.section.title)}`" />

        <div :class="styles.headerBar">
            <div :class="styles.headerMeta">
                <div :class="styles.headerTitleRow">
                    <h1 :class="styles.headerTitle">
                        {{ t(props.section.title) }}
                    </h1>
                    <Badge variant="outline" :class="styles.liveBadge">
                        <span :class="styles.liveDot" />
                        <span>{{
                            isLivePolling ? t('Realtime') : t('Paused')
                        }}</span>
                    </Badge>
                </div>
                <p :class="styles.headerDescription">
                    {{ t(props.section.description) }}
                </p>
            </div>

            <div :class="styles.headerActions">
                <Button variant="outline" size="sm" @click="togglePolling">
                    {{
                        isLivePolling
                            ? t('Pause Realtime')
                            : t('Resume Realtime')
                    }}
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="isRefreshing"
                    @click="refreshNow"
                >
                    <RefreshCw :class="styles.iconXs" />
                    <span>{{ t('Refresh') }}</span>
                </Button>
            </div>
        </div>

        <div :class="styles.kpiGrid">
            <div
                v-for="kpi in props.kpis.slice(0, 4)"
                :key="kpi.id"
                :class="styles.kpiCard"
            >
                <div :class="styles.kpiTop">
                    <span :class="styles.kpiTitle">{{ t(kpi.title) }}</span>
                    <Badge variant="secondary">{{ t(kpi.badge) }}</Badge>
                </div>
                <div :class="styles.kpiValue">{{ kpi.value }}</div>
                <p :class="styles.kpiSubtitle">{{ t(kpi.subtitle) }}</p>
            </div>
        </div>

        <component :is="activeLayoutComponent" v-bind="activeLayoutProps" />
    </div>
</template>
