<script setup lang="ts">
import {
    Clock,
    Download,
    Eye,
    FileSpreadsheet,
    FileText,
    Globe,
    Laptop,
    MapPin,
    RotateCcw,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import {
    AnaliticsDetailDialog,
    type AnaliticsDetailPayload,
} from '@/components/cms/analytics/dialogs';
import { AnaliticsWorldMap } from '@/components/cms/analytics/maps';
import { CmsDataTable, type CmsDataColumnDef } from '@/components/cms/tables';
import { MetricChartWidget } from '@/components/main/charts';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import reportsConfig from '@/configs/analitics/reports.json';
import workspaceConfig from '@/configs/analitics/workspace.json';
import {
    formatDateFirst,
    formatDateOnly,
    formatTimeOnly,
    resolveUserTypeLabel,
} from '@/lib/dateTime';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    AnaliticsVisitorRecord,
    MainChartData,
    TrackingCountryBreakdownRow,
    TrackingMapPoint,
    TrackingOsBreakdownRow,
    TrackingRecordsPayload,
    TrackingTimeBreakdownRow,
    TrackingVisitorProfile,
} from '@/types';

type TabKey = 'map' | 'countries' | 'os' | 'visit_time' | 'export';

type Props = {
    reportData: TrackingRecordsPayload;
    canExport?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    canExport: false,
});

const { t } = useI18n();
const workspaceStyles = computed(() => resolveSlotClasses(workspaceConfig));
const styles = computed(() => resolveSlotClasses(reportsConfig));

const activeTab = ref<TabKey>('map');
const isDetailOpen = ref(false);
const activeDetail = ref<AnaliticsDetailPayload | null>(null);

const selectedContinent = ref<string>('global');
const selectedCountry = ref<string>('all');
const selectedRegion = ref<string>('all');
const selectedCity = ref<string>('all');
const selectedDistrict = ref<string>('all');
const selectedVillage = ref<string>('all');
const selectedGeoSource = ref<string>('all');

const exportScope = ref<
    'timeline' | 'map_clusters' | 'countries' | 'os' | 'visit_time'
>('timeline');
const exportFromDate = ref<string>('');
const exportToDate = ref<string>('');

const uniqueNonEmpty = (values: Array<string | undefined | null>): string[] =>
    Array.from(
        new Set(
            values
                .map((v) => String(v ?? '').trim())
                .filter((v) => v !== '' && v !== '-'),
        ),
    ).sort((a, b) => a.localeCompare(b));

const continentOptions = computed<string[]>(() =>
    uniqueNonEmpty(props.reportData.records.map((r) => r.continent ?? 'Asia')),
);

const recordsAfterContinent = computed<AnaliticsVisitorRecord[]>(() =>
    selectedContinent.value === 'global'
        ? props.reportData.records
        : props.reportData.records.filter(
              (r) => (r.continent ?? 'Asia') === selectedContinent.value,
          ),
);

const countryOptions = computed<string[]>(() =>
    uniqueNonEmpty(recordsAfterContinent.value.map((r) => r.country_name)),
);

const recordsAfterCountry = computed<AnaliticsVisitorRecord[]>(() =>
    selectedCountry.value === 'all'
        ? recordsAfterContinent.value
        : recordsAfterContinent.value.filter(
              (r) => r.country_name === selectedCountry.value,
          ),
);

const regionOptions = computed<string[]>(() =>
    uniqueNonEmpty(recordsAfterCountry.value.map((r) => r.region_name)),
);

const recordsAfterRegion = computed<AnaliticsVisitorRecord[]>(() =>
    selectedRegion.value === 'all'
        ? recordsAfterCountry.value
        : recordsAfterCountry.value.filter(
              (r) => r.region_name === selectedRegion.value,
          ),
);

const cityOptions = computed<string[]>(() =>
    uniqueNonEmpty(recordsAfterRegion.value.map((r) => r.city)),
);

const recordsAfterCity = computed<AnaliticsVisitorRecord[]>(() =>
    selectedCity.value === 'all'
        ? recordsAfterRegion.value
        : recordsAfterRegion.value.filter((r) => r.city === selectedCity.value),
);

const districtOptions = computed<string[]>(() =>
    uniqueNonEmpty(recordsAfterCity.value.map((r) => r.district)),
);

const recordsAfterDistrict = computed<AnaliticsVisitorRecord[]>(() =>
    selectedDistrict.value === 'all'
        ? recordsAfterCity.value
        : recordsAfterCity.value.filter(
              (r) => (r.district ?? '-') === selectedDistrict.value,
          ),
);

const villageOptions = computed<string[]>(() =>
    uniqueNonEmpty(recordsAfterDistrict.value.map((r) => r.village)),
);

const recordsAfterVillage = computed<AnaliticsVisitorRecord[]>(() =>
    selectedVillage.value === 'all'
        ? recordsAfterDistrict.value
        : recordsAfterDistrict.value.filter(
              (r) => (r.village ?? '-') === selectedVillage.value,
          ),
);

const geoSourceOptions = computed<string[]>(() =>
    uniqueNonEmpty(recordsAfterVillage.value.map((r) => r.geo_source)),
);

const filteredRecords = computed<AnaliticsVisitorRecord[]>(() =>
    selectedGeoSource.value === 'all'
        ? recordsAfterVillage.value
        : recordsAfterVillage.value.filter(
              (r) =>
                  (r.geo_source ?? 'ip_fallback') === selectedGeoSource.value,
          ),
);

const filteredMapPoints = computed<TrackingMapPoint[]>(() =>
    props.reportData.mapPoints.filter((point) => {
        if (
            selectedContinent.value !== 'global' &&
            (point.continent ?? 'Asia') !== selectedContinent.value
        ) {
            return false;
        }
        if (
            selectedCountry.value !== 'all' &&
            point.country_name !== selectedCountry.value
        ) {
            return false;
        }
        if (
            selectedRegion.value !== 'all' &&
            point.region_name !== selectedRegion.value
        ) {
            return false;
        }
        if (selectedCity.value !== 'all' && point.city !== selectedCity.value) {
            return false;
        }
        if (
            selectedDistrict.value !== 'all' &&
            (point.district ?? '-') !== selectedDistrict.value
        ) {
            return false;
        }
        if (
            selectedVillage.value !== 'all' &&
            (point.village ?? '-') !== selectedVillage.value
        ) {
            return false;
        }
        if (
            selectedGeoSource.value !== 'all' &&
            (point.geo_source ?? 'ip_fallback') !== selectedGeoSource.value
        ) {
            return false;
        }

        return true;
    }),
);

watch(selectedContinent, () => {
    selectedCountry.value = 'all';
    selectedRegion.value = 'all';
    selectedCity.value = 'all';
    selectedDistrict.value = 'all';
    selectedVillage.value = 'all';
});

watch(selectedCountry, () => {
    selectedRegion.value = 'all';
    selectedCity.value = 'all';
    selectedDistrict.value = 'all';
    selectedVillage.value = 'all';
});

watch(selectedRegion, () => {
    selectedCity.value = 'all';
    selectedDistrict.value = 'all';
    selectedVillage.value = 'all';
});

watch(selectedCity, () => {
    selectedDistrict.value = 'all';
    selectedVillage.value = 'all';
});

watch(selectedDistrict, () => {
    selectedVillage.value = 'all';
});

const resetGeoHierarchy = (): void => {
    selectedContinent.value = 'global';
    selectedCountry.value = 'all';
    selectedRegion.value = 'all';
    selectedCity.value = 'all';
    selectedDistrict.value = 'all';
    selectedVillage.value = 'all';
    selectedGeoSource.value = 'all';
};

const selectedPointId = ref<string | null>(
    props.reportData.mapPoints[0]?.id ?? null,
);

const handleSelectPoint = (point: TrackingMapPoint): void => {
    selectedPointId.value = point.id;
};

const openVisitorProfile = (visitor: TrackingVisitorProfile): void => {
    activeDetail.value = { kind: 'tracking_visitor', record: visitor };
    isDetailOpen.value = true;
};

const openRecordDetail = (record: AnaliticsVisitorRecord): void => {
    activeDetail.value = { kind: 'visitor', record };
    isDetailOpen.value = true;
};

const focusPointForRecord = (record: AnaliticsVisitorRecord): void => {
    const matched = filteredMapPoints.value.find(
        (point) =>
            point.country_code === record.country_code &&
            point.city === record.city,
    );
    if (matched) {
        selectedPointId.value = matched.id;
    }
};

const formatGeoSourceLabel = (source?: string | null): string => {
    switch (source) {
        case 'browser_gps':
            return 'GPS Live';
        case 'ip_geo':
            return 'Open-Source IP Geo';
        case 'proxy_header':
            return 'Proxy Geo Header';
        default:
            return 'Timezone / IP Fallback';
    }
};

const emptyFallbackChart: MainChartData = {
    title: 'Telemetry Breakdown',
    description: 'No tracking records in selected scope',
    unit: 'records',
    tooltipText: 'Database telemetry summary',
    hasData: false,
    series: [],
};

const countryChartData = computed<MainChartData>(
    () => props.reportData.countryChart ?? emptyFallbackChart,
);
const osChartData = computed<MainChartData>(
    () => props.reportData.osChart ?? emptyFallbackChart,
);
const timeChartData = computed<MainChartData>(
    () => props.reportData.timeChart ?? emptyFallbackChart,
);

const trackingColumns = computed<CmsDataColumnDef<AnaliticsVisitorRecord>[]>(
    () => [
        {
            key: 'occurred_at',
            label: t('Date & Time'),
            filterable: true,
            hideable: true,
            filterValue: (row) => formatDateOnly(row.occurred_at),
        },
        {
            key: 'location_label',
            label: t('Geo Hierarchy'),
            filterable: true,
            hideable: true,
        },
        {
            key: 'user_name',
            label: t('Visitor & Type'),
            filterable: true,
            hideable: true,
            filterValue: (row) => resolveUserTypeLabel(row),
            predefinedOptions: ['Registered', 'Guest', 'Bot'],
        },
        {
            key: 'device_type',
            label: t('Device & OS'),
            filterable: true,
            hideable: true,
            filterValue: (row) => `${row.os} · ${row.browser}`,
        },
        {
            key: 'language',
            label: t('Language'),
            filterable: true,
            hideable: true,
            filterValue: (row) => String(row.language ?? 'en').toUpperCase(),
        },
        { key: 'slug', label: t('Page'), filterable: true, hideable: true },
        {
            key: 'action_name',
            label: t('Action'),
            filterable: true,
            hideable: true,
        },
        {
            key: 'actions',
            label: t('Inspect'),
            filterable: false,
            hideable: false,
            alignRight: true,
        },
    ],
);

const countryColumns = computed<
    CmsDataColumnDef<TrackingCountryBreakdownRow>[]
>(() => [
    {
        key: 'country_name',
        label: t('Country'),
        filterable: false,
        hideable: false,
    },
    {
        key: 'continent',
        label: t('Continent'),
        filterable: true,
        hideable: true,
    },
    {
        key: 'unique_visitors',
        label: t('Unique Visitors'),
        filterable: false,
        hideable: true,
    },
    {
        key: 'visits_count',
        label: t('Visits'),
        filterable: false,
        hideable: true,
    },
    {
        key: 'actions_count',
        label: t('Actions'),
        filterable: false,
        hideable: true,
    },
    {
        key: 'total_records',
        label: t('Total Records'),
        filterable: false,
        hideable: true,
    },
    {
        key: 'last_seen_at',
        label: t('Last Access'),
        filterable: true,
        hideable: true,
        filterValue: (row) => formatDateOnly(row.last_seen_at),
    },
]);

const osColumns = computed<CmsDataColumnDef<TrackingOsBreakdownRow>[]>(() => [
    {
        key: 'os',
        label: t('Operating System'),
        filterable: false,
        hideable: false,
    },
    {
        key: 'top_browser',
        label: t('Top Browser'),
        filterable: true,
        hideable: true,
    },
    {
        key: 'top_device',
        label: t('Top Device'),
        filterable: true,
        hideable: true,
    },
    {
        key: 'unique_visitors',
        label: t('Unique Visitors'),
        filterable: false,
        hideable: true,
    },
    {
        key: 'visits_count',
        label: t('Visits'),
        filterable: false,
        hideable: true,
    },
    {
        key: 'total_records',
        label: t('Total Records'),
        filterable: false,
        hideable: true,
    },
    {
        key: 'last_seen_at',
        label: t('Last Access'),
        filterable: true,
        hideable: true,
        filterValue: (row) => formatDateOnly(row.last_seen_at),
    },
]);

const timeColumns = computed<CmsDataColumnDef<TrackingTimeBreakdownRow>[]>(
    () => [
        {
            key: 'date',
            label: t('Date'),
            filterable: true,
            hideable: false,
        },
        {
            key: 'time_slot',
            label: t('Time'),
            filterable: true,
            hideable: true,
        },
        {
            key: 'user_type',
            label: t('User Type'),
            filterable: true,
            hideable: true,
            predefinedOptions: ['registered', 'guest', 'bot'],
        },
        {
            key: 'unique_visitors',
            label: t('Unique Visitors'),
            filterable: false,
            hideable: true,
        },
        {
            key: 'visits_count',
            label: t('Visits'),
            filterable: false,
            hideable: true,
        },
        {
            key: 'actions_count',
            label: t('Actions'),
            filterable: false,
            hideable: true,
        },
        {
            key: 'total_records',
            label: t('Total Records'),
            filterable: false,
            hideable: true,
        },
        {
            key: 'top_page',
            label: t('Top Page'),
            filterable: true,
            hideable: true,
            filterValue: (row) => `/${row.top_page}`,
        },
    ],
);

const buildExportUrl = (format: 'excel' | 'pdf'): string => {
    const params = new URLSearchParams();
    params.set('scope', exportScope.value);
    if (exportFromDate.value) {
        params.set('from_date', exportFromDate.value);
    }
    if (exportToDate.value) {
        params.set('to_date', exportToDate.value);
    }
    if (selectedContinent.value !== 'global') {
        params.set('continent', selectedContinent.value);
    }
    if (selectedCountry.value !== 'all') {
        params.set('country', selectedCountry.value);
    }
    if (selectedRegion.value !== 'all') {
        params.set('region', selectedRegion.value);
    }
    if (selectedCity.value !== 'all') {
        params.set('city', selectedCity.value);
    }
    if (selectedDistrict.value !== 'all') {
        params.set('district', selectedDistrict.value);
    }
    if (selectedVillage.value !== 'all') {
        params.set('village', selectedVillage.value);
    }
    if (selectedGeoSource.value !== 'all') {
        params.set('geo_source', selectedGeoSource.value);
    }

    return `/api/v1/analitics/tracking-records/export/${format}?${params.toString()}`;
};

const downloadExport = (format: 'excel' | 'pdf'): void => {
    window.open(buildExportUrl(format), '_blank', 'noopener');
};
</script>

<template>
    <div :class="styles.stack">
        <div :class="workspaceStyles.tabBar">
            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'map'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'map'"
            >
                <MapPin :class="styles.iconSm" />
                <span>{{ t('Map') }}</span>
            </button>
            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'countries'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'countries'"
            >
                <Globe :class="styles.iconSm" />
                <span>{{ t('Countries') }}</span>
            </button>
            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'os'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'os'"
            >
                <Laptop :class="styles.iconSm" />
                <span>{{ t('Operating Systems') }}</span>
            </button>
            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'visit_time'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'visit_time'"
            >
                <Clock :class="styles.iconSm" />
                <span>{{ t('Visit Time') }}</span>
            </button>
            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'export'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'export'"
            >
                <Download :class="styles.iconSm" />
                <span>{{ t('Export Data') }}</span>
            </button>
        </div>

        <div v-if="activeTab === 'map'" :class="styles.stack">
            <div :class="styles.geoFilterCard">
                <div :class="styles.geoFilterHeader">
                    <div>
                        <h3 :class="styles.geoFilterTitle">
                            {{ t('Geographic Hierarchy Filter') }}
                        </h3>
                        <p :class="styles.geoFilterSubtitle">
                            {{
                                t(
                                    'Filter interactively from Continent down to Country, Province, City, District, Village, and Geo-Location.',
                                )
                            }}
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="resetGeoHierarchy"
                    >
                        <RotateCcw :class="styles.iconXs" />
                        <span>{{ t('Global Reset') }}</span>
                    </Button>
                </div>

                <div :class="styles.geoFilterGrid">
                    <div :class="styles.fieldGroup">
                        <Label :class="styles.fieldLabel">{{
                            t('Continent')
                        }}</Label>
                        <Select v-model="selectedContinent">
                            <SelectTrigger :class="styles.selectFull">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="global">{{
                                    t('Global')
                                }}</SelectItem>
                                <SelectItem
                                    v-for="item in continentOptions"
                                    :key="item"
                                    :value="item"
                                >
                                    {{ item }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.fieldGroup">
                        <Label :class="styles.fieldLabel">{{
                            t('Country')
                        }}</Label>
                        <Select v-model="selectedCountry">
                            <SelectTrigger :class="styles.selectFull">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{{
                                    t('All Countries')
                                }}</SelectItem>
                                <SelectItem
                                    v-for="item in countryOptions"
                                    :key="item"
                                    :value="item"
                                >
                                    {{ item }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.fieldGroup">
                        <Label :class="styles.fieldLabel">{{
                            t('Province')
                        }}</Label>
                        <Select v-model="selectedRegion">
                            <SelectTrigger :class="styles.selectFull">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{{
                                    t('All Provinces')
                                }}</SelectItem>
                                <SelectItem
                                    v-for="item in regionOptions"
                                    :key="item"
                                    :value="item"
                                >
                                    {{ item }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.fieldGroup">
                        <Label :class="styles.fieldLabel">{{
                            t('City')
                        }}</Label>
                        <Select v-model="selectedCity">
                            <SelectTrigger :class="styles.selectFull">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{{
                                    t('All Cities')
                                }}</SelectItem>
                                <SelectItem
                                    v-for="item in cityOptions"
                                    :key="item"
                                    :value="item"
                                >
                                    {{ item }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.fieldGroup">
                        <Label :class="styles.fieldLabel">{{
                            t('District')
                        }}</Label>
                        <Select v-model="selectedDistrict">
                            <SelectTrigger :class="styles.selectFull">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{{
                                    t('All Districts')
                                }}</SelectItem>
                                <SelectItem
                                    v-for="item in districtOptions"
                                    :key="item"
                                    :value="item"
                                >
                                    {{ item }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.fieldGroup">
                        <Label :class="styles.fieldLabel">{{
                            t('Village')
                        }}</Label>
                        <Select v-model="selectedVillage">
                            <SelectTrigger :class="styles.selectFull">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{{
                                    t('All Villages')
                                }}</SelectItem>
                                <SelectItem
                                    v-for="item in villageOptions"
                                    :key="item"
                                    :value="item"
                                >
                                    {{ item }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.fieldGroup">
                        <Label :class="styles.fieldLabel">{{
                            t('Geo-Location')
                        }}</Label>
                        <Select v-model="selectedGeoSource">
                            <SelectTrigger :class="styles.selectFull">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">{{
                                    t('All Geo Sources')
                                }}</SelectItem>
                                <SelectItem
                                    v-for="item in geoSourceOptions"
                                    :key="item"
                                    :value="item"
                                >
                                    {{ formatGeoSourceLabel(item) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </div>

            <AnaliticsWorldMap
                :points="filteredMapPoints"
                :selected-point-id="selectedPointId"
                @select-point="handleSelectPoint"
                @inspect-visitor="openVisitorProfile"
            />

            <div :class="workspaceStyles.panelCard">
                <div :class="workspaceStyles.panelHeader">
                    <div :class="workspaceStyles.panelTitleWrap">
                        <h2 :class="workspaceStyles.panelTitle">
                            {{ t('Mapped Tracking Records') }}
                        </h2>
                        <p :class="workspaceStyles.panelDescription">
                            {{
                                t(
                                    'Click any geo marker above or inspect individual tracked user events below.',
                                )
                            }}
                        </p>
                    </div>
                </div>

                <div :class="workspaceStyles.panelBody">
                    <CmsDataTable
                        :rows="filteredRecords"
                        :columns="trackingColumns"
                        :selectable="false"
                        row-key="id"
                        :search-placeholder="
                            t(
                                'Search city, country, visitor, device, or page...',
                            )
                        "
                        :search-fields="[
                            'continent',
                            'country_name',
                            'region_name',
                            'city',
                            'district',
                            'village',
                            'user_name',
                            'device_type',
                            'browser',
                            'os',
                            'slug',
                            'action_name',
                        ]"
                    >
                        <template #cell-occurred_at="{ row }">
                            <div :class="styles.cellStack">
                                <span :class="styles.cellPrimary">
                                    {{ formatDateOnly(row.occurred_at) }}
                                </span>
                                <span :class="styles.cellSecondary">
                                    {{ formatTimeOnly(row.occurred_at) }}
                                </span>
                            </div>
                        </template>

                        <template #cell-location_label="{ row }">
                            <div :class="styles.cellStack">
                                <span :class="styles.cellPrimary">
                                    {{ row.location_label }}
                                </span>
                                <span :class="styles.cellSecondary">
                                    {{ row.continent || 'Asia' }} ·
                                    {{ row.region_name || '-' }}
                                    {{
                                        row.district && row.district !== '-'
                                            ? `· ${row.district}`
                                            : ''
                                    }}
                                    {{
                                        row.village && row.village !== '-'
                                            ? `· ${row.village}`
                                            : ''
                                    }}
                                </span>
                                <span :class="styles.cellSecondary">
                                    {{ row.latitude ?? '-' }},
                                    {{ row.longitude ?? '-' }}
                                </span>
                            </div>
                        </template>

                        <template #cell-user_name="{ row }">
                            <div :class="styles.cellStack">
                                <span :class="styles.cellPrimary">
                                    {{ row.user_name }}
                                </span>
                                <div :class="styles.badgeRow">
                                    <Badge
                                        :variant="
                                            resolveUserTypeLabel(row) ===
                                            'Registered'
                                                ? 'default'
                                                : resolveUserTypeLabel(row) ===
                                                    'Bot'
                                                  ? 'destructive'
                                                  : 'secondary'
                                        "
                                    >
                                        {{ t(resolveUserTypeLabel(row)) }}
                                    </Badge>
                                    <span :class="styles.cellSecondary">
                                        {{ row.ip_masked }}
                                    </span>
                                </div>
                            </div>
                        </template>

                        <template #cell-device_type="{ row }">
                            <div :class="styles.cellStack">
                                <span :class="styles.cellPrimary">
                                    {{ row.os }} · {{ row.browser }}
                                </span>
                                <span :class="styles.cellSecondary">
                                    {{ row.device_type }}
                                </span>
                            </div>
                        </template>

                        <template #cell-language="{ row }">
                            <Badge variant="secondary">
                                {{ String(row.language ?? 'en').toUpperCase() }}
                            </Badge>
                        </template>

                        <template #cell-slug="{ row }">
                            <span :class="styles.cellMono"
                                >/{{ row.slug }}</span
                            >
                        </template>

                        <template #cell-actions="{ row }">
                            <div :class="styles.actionGroup">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    @click="focusPointForRecord(row)"
                                >
                                    <MapPin :class="styles.iconXs" />
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="openRecordDetail(row)"
                                >
                                    <Eye :class="styles.iconXs" />
                                    <span>{{ t('Detail') }}</span>
                                </Button>
                            </div>
                        </template>
                    </CmsDataTable>
                </div>
            </div>
        </div>

        <div v-else-if="activeTab === 'countries'" :class="styles.stack">
            <div :class="styles.singleChartWrap">
                <MetricChartWidget :chart="countryChartData" variant="column" />
            </div>

            <div :class="workspaceStyles.panelCard">
                <div :class="workspaceStyles.panelHeader">
                    <div :class="workspaceStyles.panelTitleWrap">
                        <h2 :class="workspaceStyles.panelTitle">
                            {{ t('Visitor Distribution by Country') }}
                        </h2>
                        <p :class="workspaceStyles.panelDescription">
                            {{
                                t(
                                    'Country breakdown showing unique visitors, page visits, and recorded interactions.',
                                )
                            }}
                        </p>
                    </div>
                </div>

                <div :class="workspaceStyles.panelBody">
                    <CmsDataTable
                        :rows="props.reportData.countryBreakdown ?? []"
                        :columns="countryColumns"
                        :selectable="false"
                        row-key="id"
                        :search-placeholder="
                            t('Search country or continent...')
                        "
                        :search-fields="[
                            'country_name',
                            'country_code',
                            'continent',
                        ]"
                    >
                        <template #cell-country_name="{ row }">
                            <div :class="styles.cellStack">
                                <span :class="styles.cellPrimary">
                                    {{ row.country_name }}
                                </span>
                                <span :class="styles.cellMono">
                                    {{ row.country_code }}
                                </span>
                            </div>
                        </template>

                        <template #cell-last_seen_at="{ row }">
                            <span :class="styles.cellPrimary">
                                {{ formatDateFirst(row.last_seen_at) }}
                            </span>
                        </template>
                    </CmsDataTable>
                </div>
            </div>
        </div>

        <div v-else-if="activeTab === 'os'" :class="styles.stack">
            <div :class="styles.singleChartWrap">
                <MetricChartWidget :chart="osChartData" variant="donut" />
            </div>

            <div :class="workspaceStyles.panelCard">
                <div :class="workspaceStyles.panelHeader">
                    <div :class="workspaceStyles.panelTitleWrap">
                        <h2 :class="workspaceStyles.panelTitle">
                            {{ t('Visitor Operating Systems') }}
                        </h2>
                        <p :class="workspaceStyles.panelDescription">
                            {{
                                t(
                                    'Aggregated platform, browser, and device statistics grouped by operating system.',
                                )
                            }}
                        </p>
                    </div>
                </div>

                <div :class="workspaceStyles.panelBody">
                    <CmsDataTable
                        :rows="props.reportData.osBreakdown ?? []"
                        :columns="osColumns"
                        :selectable="false"
                        row-key="id"
                        :search-placeholder="
                            t('Search OS, browser, or device type...')
                        "
                        :search-fields="['os', 'top_browser', 'top_device']"
                    >
                        <template #cell-last_seen_at="{ row }">
                            <span :class="styles.cellPrimary">
                                {{ formatDateFirst(row.last_seen_at) }}
                            </span>
                        </template>
                    </CmsDataTable>
                </div>
            </div>
        </div>

        <div v-else-if="activeTab === 'visit_time'" :class="styles.stack">
            <div :class="styles.singleChartWrap">
                <MetricChartWidget :chart="timeChartData" variant="area" />
            </div>

            <div :class="workspaceStyles.panelCard">
                <div :class="workspaceStyles.panelHeader">
                    <div :class="workspaceStyles.panelTitleWrap">
                        <h2 :class="workspaceStyles.panelTitle">
                            {{ t('Visit Activity Grouped by Date & Time') }}
                        </h2>
                        <p :class="workspaceStyles.panelDescription">
                            {{
                                t(
                                    'Chronological sessions organized with date first, time slot, and visitor type.',
                                )
                            }}
                        </p>
                    </div>
                </div>

                <div :class="workspaceStyles.panelBody">
                    <CmsDataTable
                        :rows="props.reportData.timeBreakdown ?? []"
                        :columns="timeColumns"
                        :selectable="false"
                        row-key="id"
                        :search-placeholder="
                            t('Search date, time slot, user type, or page...')
                        "
                        :search-fields="[
                            'date',
                            'time_slot',
                            'user_type',
                            'top_page',
                        ]"
                    >
                        <template #cell-user_type="{ row }">
                            <Badge
                                :variant="
                                    row.user_type === 'registered'
                                        ? 'default'
                                        : row.user_type === 'bot'
                                          ? 'destructive'
                                          : 'secondary'
                                "
                            >
                                {{ t(String(row.user_type).toUpperCase()) }}
                            </Badge>
                        </template>

                        <template #cell-top_page="{ row }">
                            <span :class="styles.cellMono"
                                >/{{ row.top_page }}</span
                            >
                        </template>
                    </CmsDataTable>
                </div>
            </div>
        </div>

        <div
            v-else-if="activeTab === 'export'"
            :class="workspaceStyles.panelCard"
        >
            <div :class="workspaceStyles.panelHeader">
                <div :class="workspaceStyles.panelTitleWrap">
                    <h2 :class="workspaceStyles.panelTitle">
                        {{ t('Export Tracking Records (PDF & Excel)') }}
                    </h2>
                    <p :class="workspaceStyles.panelDescription">
                        {{
                            t(
                                'Export geographic telemetry, country metrics, OS statistics, or time-bucketed tracking data.',
                            )
                        }}
                    </p>
                </div>
            </div>

            <div :class="workspaceStyles.panelBody">
                <div :class="styles.stack">
                    <div v-if="!props.canExport" :class="styles.noticeBanner">
                        {{
                            t(
                                'Export permissions are restricted to Admin and Superadmin roles.',
                            )
                        }}
                    </div>

                    <div :class="styles.filterToolbar">
                        <div :class="styles.filterFields">
                            <div :class="styles.fieldGroup">
                                <Label>{{ t('Export Dataset') }}</Label>
                                <Select v-model="exportScope">
                                    <SelectTrigger :class="styles.selectMedium">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="timeline">
                                            {{ t('Mapped Timeline Records') }}
                                        </SelectItem>
                                        <SelectItem value="map_clusters">
                                            {{ t('Map Geo Clusters') }}
                                        </SelectItem>
                                        <SelectItem value="countries">
                                            {{ t('Countries Breakdown') }}
                                        </SelectItem>
                                        <SelectItem value="os">
                                            {{ t('Operating Systems') }}
                                        </SelectItem>
                                        <SelectItem value="visit_time">
                                            {{ t('Visit Time Summary') }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div :class="styles.fieldGroup">
                                <Label>{{ t('From Date') }}</Label>
                                <Input
                                    v-model="exportFromDate"
                                    type="date"
                                    :class="styles.dateInput"
                                />
                            </div>

                            <div :class="styles.fieldGroup">
                                <Label>{{ t('To Date') }}</Label>
                                <Input
                                    v-model="exportToDate"
                                    type="date"
                                    :class="styles.dateInput"
                                />
                            </div>
                        </div>
                    </div>

                    <div :class="styles.exportGrid">
                        <div :class="styles.exportCard">
                            <div :class="styles.exportHeader">
                                <div>
                                    <div :class="styles.exportTitle">
                                        {{ t('Excel Workbook (.xlsx)') }}
                                    </div>
                                    <p :class="styles.exportDesc">
                                        {{
                                            t(
                                                'Structured spreadsheet compatible with Microsoft Excel and Google Sheets.',
                                            )
                                        }}
                                    </p>
                                </div>
                                <FileSpreadsheet :class="styles.iconSm" />
                            </div>
                            <div :class="styles.exportActions">
                                <Button
                                    :disabled="!props.canExport"
                                    @click="downloadExport('excel')"
                                >
                                    <Download :class="styles.iconXs" />
                                    <span>{{ t('Download Excel') }}</span>
                                </Button>
                            </div>
                        </div>

                        <div :class="styles.exportCard">
                            <div :class="styles.exportHeader">
                                <div>
                                    <div :class="styles.exportTitle">
                                        {{ t('PDF Report (.pdf)') }}
                                    </div>
                                    <p :class="styles.exportDesc">
                                        {{
                                            t(
                                                'Print-ready landscape PDF including KPI summaries and visitor telemetry tables.',
                                            )
                                        }}
                                    </p>
                                </div>
                                <FileText :class="styles.iconSm" />
                            </div>
                            <div :class="styles.exportActions">
                                <Button
                                    variant="outline"
                                    :disabled="!props.canExport"
                                    @click="downloadExport('pdf')"
                                >
                                    <Download :class="styles.iconXs" />
                                    <span>{{ t('Download PDF') }}</span>
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <AnaliticsDetailDialog
            v-model:open="isDetailOpen"
            :detail="activeDetail"
        />
    </div>
</template>
