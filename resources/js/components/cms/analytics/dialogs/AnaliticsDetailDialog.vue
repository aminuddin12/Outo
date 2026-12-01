<script setup lang="ts">
import { computed } from 'vue';
import GestureMotionDialog from '@/components/cms/layouts/GestureMotionDialog.vue';
import { CmsDataTable, type CmsDataColumnDef } from '@/components/cms/tables';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import reportsConfig from '@/configs/analitics/reports.json';
import { formatDateFirst } from '@/lib/dateTime';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    AnaliticsGroupedIpReport,
    AnaliticsPageReportRow,
    AnaliticsVisitorRecord,
    SystemErrorLogRecord,
    SystemSecurityRecord,
    SystemUserActionRecord,
    SystemUserDirectoryRecord,
    TrackingVisitorProfile,
} from '@/types';

export type AnaliticsDetailPayload =
    | { kind: 'visitor_group'; record: AnaliticsGroupedIpReport }
    | { kind: 'visitor'; record: AnaliticsVisitorRecord }
    | { kind: 'page'; record: AnaliticsPageReportRow }
    | { kind: 'log'; record: SystemErrorLogRecord }
    | { kind: 'security'; record: SystemSecurityRecord }
    | { kind: 'user'; record: SystemUserDirectoryRecord }
    | { kind: 'user_action'; record: SystemUserActionRecord }
    | { kind: 'tracking_visitor'; record: TrackingVisitorProfile };

type Props = {
    open: boolean;
    detail: AnaliticsDetailPayload | null;
};

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(reportsConfig));

const dialogOpen = computed({
    get: (): boolean => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const dialogTitle = computed<string>(() => {
    if (!props.detail) {
        return t('Report Detail');
    }

    switch (props.detail.kind) {
        case 'visitor_group':
            return `${t('Visitor Telemetry Detail')} · ${props.detail.record.ip_masked}`;
        case 'visitor':
            return `${t('Visitor Telemetry Detail')} · /${props.detail.record.slug}`;
        case 'page':
            return `${t('Page Report Detail')} · ${props.detail.record.title}`;
        case 'log':
            return `${t('System Log Detail')} · ${String(props.detail.record.source).toUpperCase()}`;
        case 'security':
            return `${t('Security Event Detail')} · ${props.detail.record.ip_address}`;
        case 'user':
            return `${t('User Account Audit')} · ${props.detail.record.name}`;
        case 'user_action':
            return `${t('User Action Detail')} · ${props.detail.record.user_name}`;
        case 'tracking_visitor':
            return `${t('Visitor Session Profile')} · ${props.detail.record.city}, ${props.detail.record.country_name}`;
    }
});

const dialogDescription = computed<string>(() => {
    if (!props.detail) {
        return '';
    }

    return t(
        'Read-only inspection view for recorded telemetry and audit events.',
    );
});

const visitorActionColumns = computed<
    CmsDataColumnDef<AnaliticsVisitorRecord>[]
>(() => [
    {
        key: 'occurred_at',
        label: t('Access Time'),
        filterable: false,
        hideable: true,
        defaultVisible: true,
    },
    {
        key: 'record_type',
        label: t('Record Type'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        predefinedOptions: ['visit', 'action'],
    },
    {
        key: 'slug',
        label: t('Page'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        filterValue: (row) => `/${row.slug}`,
    },
    {
        key: 'action_name',
        label: t('Action'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
    },
    {
        key: 'action_detail',
        label: t('Action Detail'),
        filterable: false,
        hideable: true,
        defaultVisible: true,
    },
    {
        key: 'engagement',
        label: t('Scroll & Dwell'),
        filterable: false,
        hideable: true,
        defaultVisible: true,
    },
    {
        key: 'device_type',
        label: t('Device & Browser'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        filterValue: (row) => `${row.device_type} · ${row.browser}`,
    },
    {
        key: 'language',
        label: t('Language'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        filterValue: (row) => String(row.language ?? 'en').toUpperCase(),
    },
    {
        key: 'status_code',
        label: t('HTTP & Risk'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        filterValue: (row) =>
            row.is_blocked ? 'Blocked' : `HTTP ${row.status_code}`,
    },
]);

const formatJson = (data: unknown): string => {
    try {
        return JSON.stringify(data ?? {}, null, 2);
    } catch {
        return '{}';
    }
};
</script>

<template>
    <GestureMotionDialog
        v-model:open="dialogOpen"
        size="fullscreen"
        :title="dialogTitle"
        :description="dialogDescription"
    >
        <div v-if="props.detail" :class="styles.stack">
            <div
                v-if="props.detail.kind === 'visitor_group'"
                :class="styles.stack"
            >
                <div :class="styles.detailGrid">
                    <div :class="styles.detailCard">
                        <div :class="styles.detailCardTitle">
                            {{ t('Visitor & Session Overview') }}
                        </div>
                        <div :class="styles.kvList">
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('IP & Visitor') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{ props.detail.record.user_name }}
                                    {{
                                        props.detail.record.user_email
                                            ? `(${props.detail.record.user_email})`
                                            : ''
                                    }}
                                    · {{ props.detail.record.ip_masked }}
                                </div>
                            </div>
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('Visits / Actions') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{ props.detail.record.visits_count }}
                                    {{ t('visits') }} /
                                    {{ props.detail.record.actions_count }}
                                    {{ t('actions') }} ({{
                                        props.detail.record.total_records
                                    }}
                                    {{ t('records') }})
                                </div>
                            </div>
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('First Seen') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{
                                        props.detail.record.first_seen_at || '-'
                                    }}
                                </div>
                            </div>
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('Last Activity') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{ props.detail.record.occurred_at || '-' }}
                                </div>
                            </div>
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('Pages Visited') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{
                                        props.detail.record.pages_visited
                                            .map((p) => `/${p}`)
                                            .join(', ') || '-'
                                    }}
                                </div>
                            </div>
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('Total Duration') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{ props.detail.record.duration_ms }} ms
                                </div>
                            </div>
                        </div>
                    </div>

                    <div :class="styles.detailCard">
                        <div :class="styles.detailCardTitle">
                            {{ t('Device, Location & Network') }}
                        </div>
                        <div :class="styles.kvList">
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('Device') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{ props.detail.record.device_type }} ·
                                    {{ props.detail.record.browser }} ·
                                    {{ props.detail.record.os }}
                                </div>
                            </div>
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('Screen') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{ props.detail.record.screen_resolution }}
                                </div>
                            </div>
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('Location') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{ props.detail.record.location_label }} ({{
                                        props.detail.record.country_code
                                    }})
                                </div>
                            </div>
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('Coordinates') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{ props.detail.record.latitude ?? '-' }},
                                    {{ props.detail.record.longitude ?? '-' }}
                                    ({{
                                        props.detail.record.geo_source ||
                                        'ip_fallback'
                                    }}
                                    {{
                                        props.detail.record.accuracy_meters
                                            ? `· ±${props.detail.record.accuracy_meters}m`
                                            : ''
                                    }})
                                </div>
                            </div>
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('Timezone') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{ props.detail.record.timezone }}
                                </div>
                            </div>
                            <div :class="styles.kvItem">
                                <div :class="styles.kvLabel">
                                    {{ t('Languages') }}
                                </div>
                                <div :class="styles.kvValue">
                                    {{
                                        props.detail.record.languages
                                            .map((l) => String(l).toUpperCase())
                                            .join(', ')
                                    }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div :class="styles.detailCard">
                    <div :class="styles.detailCardHeader">
                        <div>
                            <div :class="styles.detailCardTitlePlain">
                                {{ t('All Recorded Visitor Actions') }}
                            </div>
                            <p :class="styles.detailCardDesc">
                                {{
                                    t(
                                        'Complete chronological actions and page visits traced from this IP address.',
                                    )
                                }}
                            </p>
                        </div>
                        <Badge variant="secondary">
                            {{ props.detail.record.actions.length }}
                            {{ t('records') }}
                        </Badge>
                    </div>

                    <CmsDataTable
                        :rows="props.detail.record.actions"
                        :columns="visitorActionColumns"
                        :selectable="false"
                        row-key="id"
                        :search-placeholder="
                            t('Search action, page, target, or status...')
                        "
                        :search-fields="[
                            'slug',
                            'record_type',
                            'action_name',
                            'action_detail',
                            'device_type',
                            'browser',
                            'os',
                            'language',
                            'referer',
                        ]"
                    >
                        <template #cell-occurred_at="{ row }">
                            <span :class="styles.cellPrimary">
                                {{ formatDateFirst(row.occurred_at) }}
                            </span>
                        </template>

                        <template #cell-record_type="{ row }">
                            <Badge
                                :variant="
                                    row.record_type === 'visit'
                                        ? 'secondary'
                                        : 'outline'
                                "
                            >
                                {{ String(row.record_type).toUpperCase() }}
                            </Badge>
                        </template>

                        <template #cell-slug="{ row }">
                            <div :class="styles.cellStack">
                                <span :class="styles.cellMono">
                                    /{{ row.slug }}
                                </span>
                                <span :class="styles.cellSecondary">
                                    {{ row.referer }}
                                </span>
                            </div>
                        </template>

                        <template #cell-action_name="{ row }">
                            <Badge variant="outline">
                                {{ row.action_name }}
                            </Badge>
                        </template>

                        <template #cell-action_detail="{ row }">
                            <span :class="styles.cellPrimary">
                                {{ row.action_detail || '-' }}
                            </span>
                        </template>

                        <template #cell-engagement="{ row }">
                            <div :class="styles.badgeRow">
                                <Badge
                                    v-if="row.scroll_depth !== null"
                                    variant="secondary"
                                >
                                    {{ row.scroll_depth }}%
                                </Badge>
                                <Badge variant="outline">
                                    {{ row.duration_ms }} ms
                                </Badge>
                            </div>
                        </template>

                        <template #cell-device_type="{ row }">
                            <div :class="styles.cellStack">
                                <span :class="styles.cellPrimary">
                                    {{ row.device_type }} · {{ row.browser }}
                                </span>
                                <span :class="styles.cellSecondary">
                                    {{ row.os }} · {{ row.screen_resolution }}
                                </span>
                            </div>
                        </template>

                        <template #cell-language="{ row }">
                            <Badge variant="secondary">
                                {{ String(row.language ?? 'en').toUpperCase() }}
                            </Badge>
                        </template>

                        <template #cell-status_code="{ row }">
                            <div :class="styles.badgeRow">
                                <Badge
                                    :variant="
                                        row.is_blocked
                                            ? 'destructive'
                                            : 'outline'
                                    "
                                >
                                    HTTP {{ row.status_code }}
                                </Badge>
                                <Badge variant="secondary">
                                    {{ t('Risk') }}: {{ row.risk_score }}
                                </Badge>
                            </div>
                        </template>
                    </CmsDataTable>
                </div>
            </div>

            <div
                v-else-if="props.detail.kind === 'visitor'"
                :class="styles.detailGrid"
            >
                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Action & Session Overview') }}
                    </div>
                    <div :class="styles.kvList">
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Timestamp') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{
                                    formatDateFirst(
                                        props.detail.record.occurred_at,
                                    )
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Record Type') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{
                                    String(
                                        props.detail.record.record_type,
                                    ).toUpperCase()
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Page Slug') }}
                            </div>
                            <div :class="styles.kvValue">
                                /{{ props.detail.record.slug }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Action') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.action_name }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Action Detail') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.action_detail }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Dwell Time') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.duration_ms }} ms
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Scroll Depth') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{
                                    props.detail.record.scroll_depth !== null
                                        ? `${props.detail.record.scroll_depth}%`
                                        : '-'
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Language') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{
                                    String(
                                        props.detail.record.language,
                                    ).toUpperCase()
                                }}
                            </div>
                        </div>
                    </div>
                </div>

                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Device, Location & Network') }}
                    </div>
                    <div :class="styles.kvList">
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Visitor') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.user_name }}
                                {{
                                    props.detail.record.user_email
                                        ? `(${props.detail.record.user_email})`
                                        : ''
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Device') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.device_type }} ·
                                {{ props.detail.record.browser }} ·
                                {{ props.detail.record.os }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Screen') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.screen_resolution }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Location') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.location_label }} ({{
                                    props.detail.record.country_code
                                }})
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Coordinates') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.latitude ?? '-' }},
                                {{ props.detail.record.longitude ?? '-' }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Timezone') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.timezone }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Masked IP') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.ip_masked }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Status / Risk') }}
                            </div>
                            <div :class="styles.kvValue">
                                HTTP {{ props.detail.record.status_code }} ·
                                {{ t('Risk') }}:
                                {{ props.detail.record.risk_score }}
                            </div>
                        </div>
                    </div>
                    <div :class="styles.kvItem">
                        <div :class="styles.kvLabel">
                            {{ t('User Agent & Referer') }}
                        </div>
                        <div :class="styles.kvValue">
                            {{ props.detail.record.user_agent }} |
                            {{ props.detail.record.referer }}
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-else-if="props.detail.kind === 'page'"
                :class="styles.detailGrid"
            >
                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Page Performance Summary') }}
                    </div>
                    <div :class="styles.kvList">
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Title') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.title }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Slug') }}</div>
                            <div :class="styles.kvValue">
                                /{{ props.detail.record.slug }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Status') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.status }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Total Visits') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.views }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Unique Visitors') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.unique_visitors }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Behavior Events') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.events_count }}
                            </div>
                        </div>
                    </div>
                </div>

                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Audience & Engagement Breakdown') }}
                    </div>
                    <div :class="styles.kvList">
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Avg Scroll Depth') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.avg_scroll_depth }}%
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Avg Dwell Time') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.avg_duration_ms }} ms
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Top Device') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.top_device }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Top Language') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{
                                    String(
                                        props.detail.record.top_language,
                                    ).toUpperCase()
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Active Sections') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.sections_count }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Last Visited') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.last_visited_at || '-' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-else-if="props.detail.kind === 'log'"
                :class="styles.detailGrid"
            >
                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Log Metadata') }}
                    </div>
                    <div :class="styles.kvList">
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Source') }}</div>
                            <div :class="styles.kvValue">
                                {{
                                    String(
                                        props.detail.record.source,
                                    ).toUpperCase()
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Level') }}</div>
                            <div :class="styles.kvValue">
                                {{
                                    String(
                                        props.detail.record.level,
                                    ).toUpperCase()
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Category') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.category }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Occurred At') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{
                                    formatDateFirst(
                                        props.detail.record.occurred_at,
                                    )
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('URL / File') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.url }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Actor & IP') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.user_name }} ·
                                {{ props.detail.record.ip_address }}
                            </div>
                        </div>
                    </div>
                    <div :class="styles.kvItem">
                        <div :class="styles.kvLabel">{{ t('Message') }}</div>
                        <div :class="styles.kvValue">
                            {{ props.detail.record.message }}
                        </div>
                    </div>
                </div>

                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Stack Trace & Context Payload') }}
                    </div>
                    <pre :class="styles.codeBlock">{{
                        props.detail.record.stack_trace ||
                        formatJson(props.detail.record.context)
                    }}</pre>
                </div>
            </div>

            <div
                v-else-if="props.detail.kind === 'security'"
                :class="styles.detailGrid"
            >
                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Security Threat Summary') }}
                    </div>
                    <div :class="styles.kvList">
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Category') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.category }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Severity') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{
                                    String(
                                        props.detail.record.severity,
                                    ).toUpperCase()
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('IP Address') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.ip_address }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Reason') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.reason }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Target') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.target }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Risk Score') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.risk_score }} / 100
                            </div>
                        </div>
                    </div>
                </div>

                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Inspection Payload') }}
                    </div>
                    <pre :class="styles.codeBlock">{{
                        formatJson(props.detail.record.details)
                    }}</pre>
                </div>
            </div>

            <div
                v-else-if="props.detail.kind === 'user'"
                :class="styles.detailGrid"
            >
                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Account Audit Profile') }}
                    </div>
                    <div :class="styles.kvList">
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Name') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.name }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Email') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.email }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Roles') }}</div>
                            <div :class="styles.kvValue">
                                {{
                                    props.detail.record.roles.join(', ') ||
                                    'customer'
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Preferred Language') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{
                                    String(
                                        props.detail.record.locale,
                                    ).toUpperCase()
                                }}
                            </div>
                        </div>
                    </div>
                </div>

                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Authentication Metrics') }}
                    </div>
                    <div :class="styles.kvList">
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Successful Logins') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.login_count }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Failed Logins') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.failed_count }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Total Actions') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.actions_count }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Last Login') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.last_login_at || '-' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-else-if="props.detail.kind === 'user_action'"
                :class="styles.detailGrid"
            >
                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('User Behavior & Auth Event') }}
                    </div>
                    <div :class="styles.kvList">
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('User') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.user_name }} ({{
                                    props.detail.record.email
                                }})
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Event Type') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.event_type }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">{{ t('Status') }}</div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.status }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Occurred At') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{
                                    formatDateFirst(
                                        props.detail.record.occurred_at,
                                    )
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Device & Browser') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.device_type }} ·
                                {{ props.detail.record.browser }} ·
                                {{ props.detail.record.os }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('IP & Location') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.ip_address }} ·
                                {{ props.detail.record.location }}
                            </div>
                        </div>
                    </div>
                </div>

                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Event Metadata') }}
                    </div>
                    <pre :class="styles.codeBlock">{{
                        formatJson(props.detail.record.metadata)
                    }}</pre>
                </div>
            </div>

            <div
                v-else-if="props.detail.kind === 'tracking_visitor'"
                :class="styles.detailGrid"
            >
                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Tracked User Fingerprint') }}
                    </div>
                    <div :class="styles.kvList">
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Identity') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.user_name }}
                                {{
                                    props.detail.record.user_email
                                        ? `(${props.detail.record.user_email})`
                                        : ''
                                }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Location') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.city }},
                                {{ props.detail.record.region_name }},
                                {{ props.detail.record.country_name }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Device & OS') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.device_type }} ·
                                {{ props.detail.record.browser }} ·
                                {{ props.detail.record.os }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Language & Screen') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{
                                    String(
                                        props.detail.record.language,
                                    ).toUpperCase()
                                }}
                                ·
                                {{ props.detail.record.screen_resolution }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Masked IP & TZ') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.ip_masked }} ·
                                {{ props.detail.record.timezone }}
                            </div>
                        </div>
                        <div :class="styles.kvItem">
                            <div :class="styles.kvLabel">
                                {{ t('Visits / Actions') }}
                            </div>
                            <div :class="styles.kvValue">
                                {{ props.detail.record.visits_count }} /
                                {{ props.detail.record.actions_count }}
                            </div>
                        </div>
                    </div>
                </div>

                <div :class="styles.detailCard">
                    <div :class="styles.detailCardTitle">
                        {{ t('Chronological Activity Timeline') }}
                    </div>
                    <div :class="styles.timelineList">
                        <div
                            v-for="entry in props.detail.record.timeline"
                            :key="entry.id"
                            :class="styles.timelineItem"
                        >
                            <div :class="styles.timelineLeft">
                                <div :class="styles.cellPrimary">
                                    /{{ entry.slug }} · {{ entry.action_name }}
                                </div>
                                <div :class="styles.cellSecondary">
                                    {{ entry.action_detail }}
                                </div>
                            </div>
                            <Badge variant="outline">
                                {{ entry.occurred_at || '-' }}
                            </Badge>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <template #footer>
            <Button variant="outline" @click="dialogOpen = false">
                {{ t('Close') }}
            </Button>
        </template>
    </GestureMotionDialog>
</template>
