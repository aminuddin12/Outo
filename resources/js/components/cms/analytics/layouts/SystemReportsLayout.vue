<script setup lang="ts">
import {
    Download,
    Eye,
    FileSpreadsheet,
    FileText,
    ShieldAlert,
    Terminal,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    AnaliticsDetailDialog,
    type AnaliticsDetailPayload,
} from '@/components/cms/analytics/dialogs';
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
    SystemErrorLogRecord,
    SystemReportsPayload,
    SystemSecurityRecord,
    SystemUserActionRecord,
    SystemUserDirectoryRecord,
} from '@/types';

type TabKey = 'logs' | 'security' | 'user_actions' | 'export_reports';
type LogSourceFilter =
    | 'all'
    | 'backend'
    | 'frontend'
    | 'telescope'
    | 'laravel_log';

type Props = {
    reportData: SystemReportsPayload;
    canExport?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    canExport: false,
});

const { t } = useI18n();
const workspaceStyles = computed(() => resolveSlotClasses(workspaceConfig));
const styles = computed(() => resolveSlotClasses(reportsConfig));

const activeTab = ref<TabKey>('logs');
const sourceFilter = ref<LogSourceFilter>('all');
const isDetailOpen = ref(false);
const activeDetail = ref<AnaliticsDetailPayload | null>(null);

const exportCategory = ref<'logs' | 'security' | 'user_actions'>('logs');
const exportFromDate = ref<string>('');
const exportToDate = ref<string>('');

const filteredLogs = computed<SystemErrorLogRecord[]>(() => {
    if (sourceFilter.value === 'all') {
        return props.reportData.logs;
    }

    return props.reportData.logs.filter(
        (item) => item.source === sourceFilter.value,
    );
});

const openDetail = (payload: AnaliticsDetailPayload): void => {
    activeDetail.value = payload;
    isDetailOpen.value = true;
};

const logColumns = computed<CmsDataColumnDef<SystemErrorLogRecord>[]>(() => [
    {
        key: 'occurred_at',
        label: t('Date & Time'),
        filterable: true,
        hideable: true,
        filterValue: (row) => formatDateOnly(row.occurred_at),
    },
    {
        key: 'source',
        label: t('Source'),
        filterable: true,
        hideable: true,
        predefinedOptions: ['backend', 'frontend', 'telescope', 'laravel_log'],
    },
    {
        key: 'level',
        label: t('Level'),
        filterable: true,
        hideable: true,
        predefinedOptions: ['error', 'warning', 'info', 'critical'],
    },
    { key: 'category', label: t('Category'), filterable: true, hideable: true },
    { key: 'message', label: t('Message'), filterable: false, hideable: false },
    {
        key: 'user_name',
        label: t('Actor & Type'),
        filterable: true,
        hideable: true,
        filterValue: (row) => resolveUserTypeLabel(row),
        predefinedOptions: ['Registered', 'Guest'],
    },
    {
        key: 'actions',
        label: t('Detail'),
        filterable: false,
        hideable: false,
        alignRight: true,
    },
]);

const securityColumns = computed<CmsDataColumnDef<SystemSecurityRecord>[]>(
    () => [
        {
            key: 'occurred_at',
            label: t('Date & Time'),
            filterable: true,
            hideable: true,
            filterValue: (row) => formatDateOnly(row.occurred_at),
        },
        {
            key: 'category',
            label: t('Category'),
            filterable: true,
            hideable: true,
        },
        {
            key: 'severity',
            label: t('Severity'),
            filterable: true,
            hideable: true,
            predefinedOptions: ['critical', 'warning', 'info'],
        },
        {
            key: 'ip_address',
            label: t('IP Address'),
            filterable: true,
            hideable: true,
        },
        { key: 'reason', label: t('Reason'), filterable: true, hideable: true },
        {
            key: 'target',
            label: t('Target'),
            filterable: false,
            hideable: true,
        },
        {
            key: 'risk_score',
            label: t('Risk'),
            filterable: false,
            hideable: true,
        },
        {
            key: 'actions',
            label: t('Detail'),
            filterable: false,
            hideable: false,
            alignRight: true,
        },
    ],
);

const userDirectoryColumns = computed<
    CmsDataColumnDef<SystemUserDirectoryRecord>[]
>(() => [
    { key: 'name', label: t('User'), filterable: false, hideable: false },
    {
        key: 'roles',
        label: t('Roles'),
        filterable: true,
        hideable: true,
        filterValue: (row) => (row.roles.length ? row.roles : ['customer']),
    },
    {
        key: 'security_state',
        label: t('Auth Status'),
        filterable: true,
        hideable: true,
        filterValue: (row) =>
            row.two_factor_enabled ? '2FA Enabled' : 'Standard',
    },
    {
        key: 'login_count',
        label: t('Logins'),
        filterable: false,
        hideable: true,
    },
    {
        key: 'failed_count',
        label: t('Failed'),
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
        key: 'last_login_at',
        label: t('Last Login'),
        filterable: false,
        hideable: true,
    },
    {
        key: 'actions',
        label: t('Detail'),
        filterable: false,
        hideable: false,
        alignRight: true,
    },
]);

const userActionsColumns = computed<CmsDataColumnDef<SystemUserActionRecord>[]>(
    () => [
        {
            key: 'occurred_at',
            label: t('Date & Time'),
            filterable: true,
            hideable: true,
            filterValue: (row) => formatDateOnly(row.occurred_at),
        },
        {
            key: 'user_name',
            label: t('User'),
            filterable: true,
            hideable: true,
        },
        {
            key: 'event_type',
            label: t('Event'),
            filterable: true,
            hideable: true,
        },
        {
            key: 'status',
            label: t('Status'),
            filterable: true,
            hideable: true,
            predefinedOptions: ['success', 'failed', 'blocked', 'recorded'],
        },
        {
            key: 'ip_address',
            label: t('IP Address'),
            filterable: true,
            hideable: true,
        },
        {
            key: 'device_type',
            label: t('Device'),
            filterable: true,
            hideable: true,
        },
        {
            key: 'actions',
            label: t('Detail'),
            filterable: false,
            hideable: false,
            alignRight: true,
        },
    ],
);

const sourceFilterButtons: { value: LogSourceFilter; label: string }[] = [
    { value: 'all', label: 'All Sources' },
    { value: 'backend', label: 'Backend' },
    { value: 'frontend', label: 'Frontend' },
    { value: 'telescope', label: 'Telescope' },
    { value: 'laravel_log', label: 'Laravel Log' },
];

const buildExportUrl = (format: 'excel' | 'pdf'): string => {
    const params = new URLSearchParams();
    params.set('category', exportCategory.value);
    if (exportFromDate.value) {
        params.set('from_date', exportFromDate.value);
    }
    if (exportToDate.value) {
        params.set('to_date', exportToDate.value);
    }

    return `/api/v1/analitics/system-reports/export/${format}?${params.toString()}`;
};

const triggerExport = (format: 'excel' | 'pdf'): void => {
    window.location.href = buildExportUrl(format);
};
</script>

<template>
    <div :class="styles.stack">
        <div :class="workspaceStyles.tabBar">
            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'logs'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'logs'"
            >
                <Terminal :class="workspaceStyles.iconSm" />
                <span>{{ t('Backend & Frontend Logs') }}</span>
                <Badge variant="secondary">
                    {{ props.reportData.logs.length }}
                </Badge>
            </button>

            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'security'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'security'"
            >
                <ShieldAlert :class="workspaceStyles.iconSm" />
                <span>{{ t('Security') }}</span>
                <Badge variant="secondary">
                    {{ props.reportData.securityLogs.length }}
                </Badge>
            </button>

            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'user_actions'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'user_actions'"
            >
                <Users :class="workspaceStyles.iconSm" />
                <span>{{ t('User Actions Reports') }}</span>
                <Badge variant="secondary">
                    {{ props.reportData.userActionsLogs.length }}
                </Badge>
            </button>

            <button
                type="button"
                :class="[
                    workspaceStyles.tabButton,
                    activeTab === 'export_reports'
                        ? workspaceStyles.tabButtonActive
                        : workspaceStyles.tabButtonInactive,
                ]"
                @click="activeTab = 'export_reports'"
            >
                <Download :class="workspaceStyles.iconSm" />
                <span>{{ t('Export reports') }}</span>
            </button>
        </div>

        <div v-if="activeTab === 'logs'" :class="workspaceStyles.panelCard">
            <div :class="workspaceStyles.panelHeader">
                <div :class="workspaceStyles.panelTitleWrap">
                    <h2 :class="workspaceStyles.panelTitle">
                        {{ t('Unified Backend & Frontend Logs') }}
                    </h2>
                    <p :class="workspaceStyles.panelDescription">
                        {{
                            t(
                                'Real-time exceptions, client-side JavaScript errors, Telescope records, and Laravel log stream.',
                            )
                        }}
                    </p>
                </div>

                <div :class="styles.switcherGroup">
                    <button
                        v-for="opt in sourceFilterButtons"
                        :key="opt.value"
                        type="button"
                        :class="
                            sourceFilter === opt.value
                                ? styles.switchBtnActive
                                : styles.switchBtnIdle
                        "
                        @click="sourceFilter = opt.value"
                    >
                        {{ t(opt.label) }}
                    </button>
                </div>
            </div>

            <div :class="workspaceStyles.panelBody">
                <CmsDataTable
                    :rows="filteredLogs"
                    :columns="logColumns"
                    :selectable="false"
                    row-key="id"
                    :search-placeholder="
                        t('Search message, route, category, or user...')
                    "
                    :search-fields="[
                        'source',
                        'level',
                        'category',
                        'message',
                        'url',
                        'user_name',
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

                    <template #cell-user_name="{ row }">
                        <div :class="styles.cellStack">
                            <span :class="styles.cellPrimary">
                                {{ row.user_name }}
                            </span>
                            <div :class="styles.badgeRow">
                                <Badge variant="outline">
                                    {{ t(resolveUserTypeLabel(row)) }}
                                </Badge>
                            </div>
                        </div>
                    </template>

                    <template #cell-source="{ row }">
                        <Badge variant="outline">
                            {{ String(row.source).toUpperCase() }}
                        </Badge>
                    </template>

                    <template #cell-level="{ row }">
                        <Badge
                            :variant="
                                row.level === 'error' ||
                                row.level === 'critical'
                                    ? 'destructive'
                                    : 'secondary'
                            "
                        >
                            {{ String(row.level).toUpperCase() }}
                        </Badge>
                    </template>

                    <template #cell-message="{ row }">
                        <div :class="styles.cellStack">
                            <span :class="styles.cellPrimary">
                                {{ row.message }}
                            </span>
                            <span :class="styles.cellSecondary">
                                {{ row.url }}
                            </span>
                        </div>
                    </template>

                    <template #cell-actions="{ row }">
                        <div :class="styles.actionGroup">
                            <Button
                                variant="outline"
                                size="sm"
                                @click="
                                    openDetail({ kind: 'log', record: row })
                                "
                            >
                                <Eye :class="styles.iconXs" />
                                <span>{{ t('View') }}</span>
                            </Button>
                        </div>
                    </template>
                </CmsDataTable>
            </div>
        </div>

        <div v-else-if="activeTab === 'security'" :class="styles.stack">
            <div :class="styles.chartControlsCard">
                <MetricChartWidget
                    :chart="props.reportData.securityChart"
                    variant="bar"
                />
            </div>

            <div :class="workspaceStyles.panelCard">
                <div :class="workspaceStyles.panelHeader">
                    <div :class="workspaceStyles.panelTitleWrap">
                        <h2 :class="workspaceStyles.panelTitle">
                            {{ t('Security Events & Blocked Traffic') }}
                        </h2>
                        <p :class="workspaceStyles.panelDescription">
                            {{
                                t(
                                    'Inspect firewall IP bans, automated bot protections, and high-risk traffic attempts.',
                                )
                            }}
                        </p>
                    </div>
                </div>

                <div :class="workspaceStyles.panelBody">
                    <CmsDataTable
                        :rows="props.reportData.securityLogs"
                        :columns="securityColumns"
                        :selectable="false"
                        row-key="id"
                        :search-placeholder="
                            t('Search IP address, reason, or target...')
                        "
                        :search-fields="[
                            'category',
                            'severity',
                            'ip_address',
                            'reason',
                            'target',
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

                        <template #cell-severity="{ row }">
                            <Badge
                                :variant="
                                    row.severity === 'critical'
                                        ? 'destructive'
                                        : 'secondary'
                                "
                            >
                                {{ String(row.severity).toUpperCase() }}
                            </Badge>
                        </template>

                        <template #cell-ip_address="{ row }">
                            <span :class="styles.cellMono">
                                {{ row.ip_address }}
                            </span>
                        </template>

                        <template #cell-risk_score="{ row }">
                            <Badge variant="outline">
                                {{ row.risk_score }}/100
                            </Badge>
                        </template>

                        <template #cell-actions="{ row }">
                            <div :class="styles.actionGroup">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="
                                        openDetail({
                                            kind: 'security',
                                            record: row,
                                        })
                                    "
                                >
                                    <Eye :class="styles.iconXs" />
                                    <span>{{ t('View') }}</span>
                                </Button>
                            </div>
                        </template>
                    </CmsDataTable>
                </div>
            </div>
        </div>

        <div v-else-if="activeTab === 'user_actions'" :class="styles.stack">
            <div :class="workspaceStyles.panelCard">
                <div :class="workspaceStyles.panelHeader">
                    <div :class="workspaceStyles.panelTitleWrap">
                        <h2 :class="workspaceStyles.panelTitle">
                            {{ t('Authenticated Users Directory') }}
                        </h2>
                        <p :class="workspaceStyles.panelDescription">
                            {{
                                t(
                                    'Summary of registered accounts, role assignments, login frequency, and 2FA status.',
                                )
                            }}
                        </p>
                    </div>
                </div>

                <div :class="workspaceStyles.panelBody">
                    <CmsDataTable
                        :rows="props.reportData.userDirectory"
                        :columns="userDirectoryColumns"
                        :selectable="false"
                        row-key="id"
                        :search-placeholder="
                            t('Search user name, email, or role...')
                        "
                        :search-fields="['name', 'email']"
                    >
                        <template #cell-name="{ row }">
                            <div :class="styles.cellStack">
                                <span :class="styles.cellPrimary">
                                    {{ row.name }}
                                </span>
                                <span :class="styles.cellSecondary">
                                    {{ row.email }}
                                </span>
                            </div>
                        </template>

                        <template #cell-roles="{ row }">
                            <div :class="styles.badgeRow">
                                <Badge
                                    v-for="role in row.roles"
                                    :key="role"
                                    variant="secondary"
                                >
                                    {{ role }}
                                </Badge>
                            </div>
                        </template>

                        <template #cell-security_state="{ row }">
                            <div :class="styles.badgeRow">
                                <Badge
                                    :variant="
                                        row.is_verified ? 'default' : 'outline'
                                    "
                                >
                                    {{
                                        row.is_verified
                                            ? t('Verified')
                                            : t('Unverified')
                                    }}
                                </Badge>
                                <Badge
                                    v-if="row.two_factor_enabled"
                                    variant="secondary"
                                >
                                    2FA
                                </Badge>
                            </div>
                        </template>

                        <template #cell-last_login_at="{ row }">
                            <span :class="styles.cellPrimary">
                                {{ formatDateFirst(row.last_login_at) }}
                            </span>
                        </template>

                        <template #cell-actions="{ row }">
                            <div :class="styles.actionGroup">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="
                                        openDetail({
                                            kind: 'user',
                                            record: row,
                                        })
                                    "
                                >
                                    <Eye :class="styles.iconXs" />
                                    <span>{{ t('View') }}</span>
                                </Button>
                            </div>
                        </template>
                    </CmsDataTable>
                </div>
            </div>

            <div :class="workspaceStyles.panelCard">
                <div :class="workspaceStyles.panelHeader">
                    <div :class="workspaceStyles.panelTitleWrap">
                        <h2 :class="workspaceStyles.panelTitle">
                            {{ t('Authentication & User Behavior Logs') }}
                        </h2>
                        <p :class="workspaceStyles.panelDescription">
                            {{
                                t(
                                    'Detailed chronological trace of logins, logouts, failed auth attempts, 2FA toggles, and user actions.',
                                )
                            }}
                        </p>
                    </div>
                </div>

                <div :class="workspaceStyles.panelBody">
                    <CmsDataTable
                        :rows="props.reportData.userActionsLogs"
                        :columns="userActionsColumns"
                        :selectable="false"
                        row-key="id"
                        :search-placeholder="
                            t('Search user, email, event, or IP address...')
                        "
                        :search-fields="[
                            'user_name',
                            'email',
                            'event_type',
                            'description',
                            'ip_address',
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

                        <template #cell-user_name="{ row }">
                            <div :class="styles.cellStack">
                                <span :class="styles.cellPrimary">
                                    {{ row.user_name }}
                                </span>
                                <span :class="styles.cellSecondary">
                                    {{ row.email }}
                                </span>
                            </div>
                        </template>

                        <template #cell-event_type="{ row }">
                            <div :class="styles.cellStack">
                                <Badge variant="outline">
                                    {{ row.event_type }}
                                </Badge>
                                <span :class="styles.cellSecondary">
                                    {{ row.description }}
                                </span>
                            </div>
                        </template>

                        <template #cell-status="{ row }">
                            <Badge
                                :variant="
                                    row.status === 'failed' ||
                                    row.status === 'blocked'
                                        ? 'destructive'
                                        : 'secondary'
                                "
                            >
                                {{ row.status }}
                            </Badge>
                        </template>

                        <template #cell-device_type="{ row }">
                            <span :class="styles.cellPrimary">
                                {{ row.device_type }} · {{ row.browser }}
                            </span>
                        </template>

                        <template #cell-actions="{ row }">
                            <div :class="styles.actionGroup">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    @click="
                                        openDetail({
                                            kind: 'user_action',
                                            record: row,
                                        })
                                    "
                                >
                                    <Eye :class="styles.iconXs" />
                                    <span>{{ t('View') }}</span>
                                </Button>
                            </div>
                        </template>
                    </CmsDataTable>
                </div>
            </div>
        </div>

        <div
            v-else-if="activeTab === 'export_reports'"
            :class="workspaceStyles.panelCard"
        >
            <div :class="workspaceStyles.panelHeader">
                <div :class="workspaceStyles.panelTitleWrap">
                    <h2 :class="workspaceStyles.panelTitle">
                        {{ t('Export System Reports (PDF & Excel)') }}
                    </h2>
                    <p :class="workspaceStyles.panelDescription">
                        {{
                            t(
                                'Export system logs, security events, or user authentication audits for compliance review.',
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
                                <Label>{{ t('Report Category') }}</Label>
                                <Select v-model="exportCategory">
                                    <SelectTrigger :class="styles.selectMedium">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="logs">
                                            {{ t('Backend & Frontend Logs') }}
                                        </SelectItem>
                                        <SelectItem value="security">
                                            {{ t('Security & Firewall') }}
                                        </SelectItem>
                                        <SelectItem value="user_actions">
                                            {{ t('User Actions Reports') }}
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
                                        {{ t('Excel Spreadsheet (.xlsx)') }}
                                    </div>
                                    <p :class="styles.exportDesc">
                                        {{
                                            t(
                                                'Export complete audit dataset for offline filtering and archiving.',
                                            )
                                        }}
                                    </p>
                                </div>
                                <FileSpreadsheet :class="styles.iconSm" />
                            </div>
                            <div :class="styles.exportActions">
                                <Button
                                    :disabled="!props.canExport"
                                    @click="triggerExport('excel')"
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
                                        {{ t('Audit PDF Document (.pdf)') }}
                                    </div>
                                    <p :class="styles.exportDesc">
                                        {{
                                            t(
                                                'Formatted landscape PDF snapshot with system KPIs and audit logs.',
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
                                    @click="triggerExport('pdf')"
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
