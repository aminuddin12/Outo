<script setup lang="ts">
import {
    Activity,
    AlertTriangle,
    ArchiveRestore,
    BarChart3,
    ExternalLink,
    FileSpreadsheet,
    FolderOpen,
    Pencil,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { CmsTrackerPanel } from '@/components/cms/analytics';
import { CmsBackupRestorePanel } from '@/components/cms/backup';
import { CmsInsightPanel } from '@/components/cms/charts';
import { CmsPageEditorDialog } from '@/components/cms/dialog';
import { CmsDataTable, type CmsDataColumnDef } from '@/components/cms/tables';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useI18n } from '@/composables/useI18n';
import workspaceConfig from '@/configs/cms/workspace.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    CmsLayoutConfigData,
    CmsMediaRecord,
    CmsNavigationRecord,
    CmsPageInsightsData,
    CmsPageRecord,
    CmsPageTrackerData,
    CmsSectionRecord,
} from '@/types';

type TabKey = 'all' | 'insight' | 'tracker' | 'import_export';

type Props = {
    pages: CmsPageRecord[];
    sections?: CmsSectionRecord[];
    navigations: CmsNavigationRecord[];
    media: CmsMediaRecord[];
    locales: string[];
    layoutConfig: CmsLayoutConfigData;
    pageInsights?: CmsPageInsightsData;
    pageTracker?: CmsPageTrackerData;
};

const props = withDefaults(defineProps<Props>(), {
    sections: () => [],
    pageInsights: undefined,
    pageTracker: undefined,
});

const emit = defineEmits<{
    'update:pages': [pages: CmsPageRecord[]];
    'update:media': [media: CmsMediaRecord[]];
    notify: [payload: { tone: 'success' | 'error'; message: string }];
}>();

const { t } = useI18n();
const styles = computed(() =>
    resolveSlotClasses(workspaceConfig, {
        density: props.layoutConfig.density,
        surface: props.layoutConfig.surface_variant,
    }),
);

const activeTab = ref<TabKey>('all');
const selectedIds = ref<(number | string)[]>([]);
const bulkPresetId = ref<string>('none');
const isEditorOpen = ref(false);
const editingPage = ref<CmsPageRecord | null>(null);
const focusedPageId = ref<number | null>(null);

const selectedNumericIds = computed<number[]>(() =>
    selectedIds.value
        .map((id) => Number(id))
        .filter((num) => Number.isFinite(num)),
);

const noticeLabels = computed<Record<string, string>>(() => ({
    missing_seo_meta: t('Missing Meta Title or Meta Description'),
    missing_og_media: t('No OpenGraph image or video attached'),
    empty_sections: t('No section blocks assigned to this page'),
    incomplete_translations: t('Additional language translations incomplete'),
    pending_review: t('Status is waiting for editorial review'),
    unpublished_draft: t('Page is currently stored as an unpublished draft'),
    soft_deleted: t('Page is soft-deleted and hidden from visitors'),
}));

const statusBadgeVariant = (
    status?: string,
): 'default' | 'secondary' | 'outline' | 'destructive' => {
    if (status === 'published') {
        return 'default';
    }
    if (status === 'deleted') {
        return 'destructive';
    }
    if (status === 'need_review') {
        return 'secondary';
    }

    return 'outline';
};

const statusLabel = (status?: string): string => {
    if (status === 'published') {
        return t('Published');
    }
    if (status === 'need_review') {
        return t('Need Review');
    }
    if (status === 'deleted') {
        return t('Deleted');
    }

    return t('Draft');
};

const tableColumns = computed<CmsDataColumnDef<CmsPageRecord>[]>(() => [
    {
        key: 'title',
        label: t('Title'),
        filterable: false,
        hideable: false,
    },
    {
        key: 'slug',
        label: t('Slug'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        filterValue: (row) => `/${row.slug}`,
    },
    {
        key: 'status',
        label: t('Status'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        predefinedOptions: ['published', 'need_review', 'draft', 'deleted'],
        filterValue: (row) =>
            row.status ?? (row.is_published ? 'published' : 'draft'),
        filterOptionLabel: (val) => statusLabel(val),
    },
    {
        key: 'views',
        label: t('Page Views'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        filterValue: (row) => String(row.views_count ?? 0),
    },
    {
        key: 'languages',
        label: t('Languages'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        predefinedOptions: props.locales.filter(
            (loc): loc is string =>
                typeof loc === 'string' && loc.trim().length > 0,
        ),
        filterValue: (row) =>
            row.available_locales && row.available_locales.length > 0
                ? row.available_locales
                : ['-'],
        filterOptionLabel: (val) => String(val).toUpperCase(),
    },
    {
        key: 'categories',
        label: t('Page Categories'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        filterValue: (row) =>
            row.tags && row.tags.length > 0 ? row.tags : ['-'],
    },
    {
        key: 'navigation',
        label: t('Navigation'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        filterValue: (row) => row.header_navigation_name || t('Default'),
    },
    {
        key: 'seo',
        label: t('SEO Meta'),
        filterable: true,
        hideable: true,
        defaultVisible: false,
        filterValue: (row) =>
            row.meta_title ? t('Configured') : t('Missing SEO'),
    },
    {
        key: 'sections',
        label: t('Sections'),
        filterable: true,
        hideable: true,
        defaultVisible: false,
        filterValue: (row) => String(row.sections?.length ?? 0),
    },
    {
        key: 'created_by',
        label: t('Created By'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        filterValue: (row) => row.created_by_name || t('System'),
    },
    {
        key: 'updated_by',
        label: t('Updated By'),
        filterable: true,
        hideable: true,
        defaultVisible: true,
        filterValue: (row) => row.updated_by_name || t('System'),
    },
    {
        key: 'updated_at',
        label: t('Updated'),
        filterable: true,
        hideable: true,
        defaultVisible: false,
        filterValue: (row) =>
            row.updated_at
                ? new Date(row.updated_at).toLocaleDateString()
                : '-',
    },
    {
        key: 'actions',
        label: t('Actions'),
        filterable: false,
        hideable: false,
        alignRight: true,
    },
]);

const activeTargetPage = computed<CmsPageRecord | undefined>(() => {
    if (selectedNumericIds.value.length > 0) {
        return props.pages.find((p) => p.id === selectedNumericIds.value[0]);
    }

    return (
        props.pages.find((p) => p.id === focusedPageId.value) ?? props.pages[0]
    );
});

const openCreateDialog = (): void => {
    editingPage.value = null;
    isEditorOpen.value = true;
};

const openEditDialog = (pageItem?: CmsPageRecord): void => {
    const target = pageItem ?? activeTargetPage.value;
    if (!target) {
        return;
    }
    focusedPageId.value = target.id;
    editingPage.value = target;
    isEditorOpen.value = true;
};

const handleEditorSaved = ({
    page,
    isUpdate,
}: {
    page: CmsPageRecord;
    isUpdate: boolean;
}): void => {
    const nextPages = isUpdate
        ? props.pages.map((p) => (p.id === page.id ? page : p))
        : [...props.pages, page];
    emit('update:pages', nextPages);
};

const handleRestoredBackup = (restoredPages: CmsPageRecord[]): void => {
    const map = new Map<number, CmsPageRecord>();
    props.pages.forEach((p) => map.set(p.id, p));
    restoredPages.forEach((p) => map.set(p.id, p));
    emit('update:pages', Array.from(map.values()));
};

const deletePage = async (pageItem?: CmsPageRecord): Promise<void> => {
    const target = pageItem ?? activeTargetPage.value;
    if (!target) {
        return;
    }

    const response = await fetch(`/api/v1/cms/pages/${target.id}`, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
        },
    });

    if (response.ok) {
        emit(
            'update:pages',
            props.pages.map((p) =>
                p.id === target.id
                    ? {
                          ...p,
                          status: 'deleted',
                          is_published: false,
                          deleted_at: new Date().toISOString(),
                      }
                    : p,
            ),
        );
        selectedIds.value = selectedIds.value.filter(
            (id) => Number(id) !== target.id,
        );
        emit('notify', {
            tone: 'success',
            message: `${t('Deleted')} "/${target.slug}".`,
        });
    } else {
        emit('notify', {
            tone: 'error',
            message: t('Unable to delete page.'),
        });
    }
};

const restoreSinglePage = async (pageItem: CmsPageRecord): Promise<void> => {
    const response = await fetch(`/api/v1/cms/pages/${pageItem.id}/restore`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
        },
    });

    const json = (await response.json().catch(() => ({}))) as {
        data?: CmsPageRecord;
    };

    if (response.ok && json.data) {
        emit(
            'update:pages',
            props.pages.map((p) => (p.id === pageItem.id ? json.data! : p)),
        );
        emit('notify', {
            tone: 'success',
            message: `${t('Restored')} "/${pageItem.slug}".`,
        });
    } else {
        emit('notify', {
            tone: 'error',
            message: t('Unable to restore page.'),
        });
    }
};

const runBulkAction = async (
    action:
        | 'publish'
        | 'unpublish'
        | 'need_review'
        | 'draft'
        | 'delete'
        | 'restore'
        | 'assign_navigation',
): Promise<void> => {
    if (selectedNumericIds.value.length === 0) {
        return;
    }

    const payload: Record<string, unknown> = {
        action,
        ids: selectedNumericIds.value,
    };

    if (action === 'assign_navigation') {
        const navId =
            bulkPresetId.value !== 'none' ? Number(bulkPresetId.value) : null;
        payload.header_navigation_id = navId;
        payload.footer_navigation_id = navId;
    }

    const response = await fetch('/api/v1/cms/pages/bulk', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
        },
        body: JSON.stringify(payload),
    });

    if (response.ok) {
        const selectedSet = new Set(selectedNumericIds.value);
        emit(
            'update:pages',
            props.pages.map((p) => {
                if (!selectedSet.has(p.id)) {
                    return p;
                }
                if (action === 'delete') {
                    return {
                        ...p,
                        status: 'deleted',
                        is_published: false,
                        deleted_at: new Date().toISOString(),
                    };
                }
                if (action === 'restore') {
                    return {
                        ...p,
                        status: p.is_published ? 'published' : 'draft',
                        deleted_at: null,
                    };
                }
                if (action === 'publish') {
                    return { ...p, status: 'published', is_published: true };
                }
                if (action === 'need_review') {
                    return { ...p, status: 'need_review', is_published: false };
                }
                if (action === 'draft' || action === 'unpublish') {
                    return { ...p, status: 'draft', is_published: false };
                }
                if (action === 'assign_navigation') {
                    const navId =
                        bulkPresetId.value !== 'none'
                            ? Number(bulkPresetId.value)
                            : null;
                    const navObj = props.navigations.find(
                        (n) => n.id === navId,
                    );

                    return {
                        ...p,
                        header_navigation_id: navId,
                        footer_navigation_id: navId,
                        header_navigation_name: navObj?.name ?? null,
                        footer_navigation_name: navObj?.name ?? null,
                    };
                }

                return p;
            }),
        );
        emit('notify', {
            tone: 'success',
            message: `${t('Applied action')} "${action}".`,
        });
    } else {
        emit('notify', {
            tone: 'error',
            message: t('Bulk operation failed.'),
        });
    }
};

defineExpose({ openCreateDialog, openEditDialog });
</script>

<template>
    <div :class="styles.panelCard">
        <div v-if="props.layoutConfig.show_tabs" :class="styles.tabBar">
            <button
                type="button"
                :class="[
                    styles.tabButton,
                    activeTab === 'all'
                        ? styles.tabButtonActive
                        : styles.tabButtonInactive,
                ]"
                @click="activeTab = 'all'"
            >
                <FolderOpen :class="styles.iconXs" />
                <span>{{ t('All Pages') }}</span>
                <Badge variant="secondary">{{ props.pages.length }}</Badge>
            </button>

            <button
                type="button"
                :class="[
                    styles.tabButton,
                    activeTab === 'insight'
                        ? styles.tabButtonActive
                        : styles.tabButtonInactive,
                ]"
                @click="activeTab = 'insight'"
            >
                <BarChart3 :class="styles.iconXs" />
                <span>{{ t('Insight') }}</span>
            </button>

            <button
                type="button"
                :class="[
                    styles.tabButton,
                    activeTab === 'tracker'
                        ? styles.tabButtonActive
                        : styles.tabButtonInactive,
                ]"
                @click="activeTab = 'tracker'"
            >
                <Activity :class="styles.iconXs" />
                <span>{{ t('Tracker & Performance') }}</span>
            </button>

            <button
                type="button"
                :class="[
                    styles.tabButton,
                    activeTab === 'import_export'
                        ? styles.tabButtonActive
                        : styles.tabButtonInactive,
                ]"
                @click="activeTab = 'import_export'"
            >
                <FileSpreadsheet :class="styles.iconXs" />
                <span>{{ t('Import/Export') }}</span>
            </button>
        </div>

        <div :class="styles.panelBody">
            <template v-if="activeTab === 'all'">
                <div
                    v-if="selectedNumericIds.length > 0"
                    :class="styles.bulkBar"
                >
                    <span :class="styles.rowTitle">
                        {{ selectedNumericIds.length }} {{ t('selected') }}
                    </span>
                    <div :class="styles.bulkActions">
                        <Button
                            variant="outline"
                            size="sm"
                            @click="runBulkAction('publish')"
                        >
                            {{ t('Publish') }}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="runBulkAction('need_review')"
                        >
                            {{ t('Need Review') }}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="runBulkAction('draft')"
                        >
                            {{ t('Draft') }}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="runBulkAction('restore')"
                        >
                            {{ t('Restore') }}
                        </Button>
                        <Button
                            variant="destructive"
                            size="sm"
                            @click="runBulkAction('delete')"
                        >
                            {{ t('Delete') }}
                        </Button>
                        <Select v-model="bulkPresetId">
                            <SelectTrigger :class="styles.mediumSelect">
                                <SelectValue
                                    :placeholder="t('Assign Nav Preset')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">
                                    {{ t('Default Preset') }}
                                </SelectItem>
                                <SelectItem
                                    v-for="nav in props.navigations"
                                    :key="nav.id"
                                    :value="String(nav.id)"
                                >
                                    {{ nav.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <Button
                            variant="secondary"
                            size="sm"
                            @click="runBulkAction('assign_navigation')"
                        >
                            {{ t('Apply Nav') }}
                        </Button>
                    </div>
                </div>

                <CmsDataTable
                    v-model:selected-ids="selectedIds"
                    :rows="props.pages"
                    :columns="tableColumns"
                    :search-fields="[
                        'title',
                        'slug',
                        'meta_title',
                        'created_by_name',
                        'updated_by_name',
                    ]"
                    :density="
                        props.layoutConfig.density === 'compact'
                            ? 'compact'
                            : 'comfortable'
                    "
                    :initial-per-page="25"
                    :page-size-options="[25, 50, 100, 250]"
                    :search-placeholder="
                        t('Search pages by title, slug, meta, or author...')
                    "
                >
                    <template #toolbar>
                        <Button size="sm" @click="openCreateDialog">
                            <Plus :class="styles.iconXs" />
                            <span>{{ t('New Page') }}</span>
                        </Button>
                    </template>

                    <template #cell-title="{ row, styles: tStyles }">
                        <div :class="tStyles.titleCell">
                            <TooltipProvider
                                v-if="(row.system_notices ?? []).length > 0"
                            >
                                <Tooltip>
                                    <TooltipTrigger as-child>
                                        <button
                                            type="button"
                                            :class="tStyles.noticeButton"
                                        >
                                            <AlertTriangle
                                                :class="tStyles.noticeIcon"
                                            />
                                        </button>
                                    </TooltipTrigger>
                                    <TooltipContent
                                        :class="tStyles.noticeTooltip"
                                    >
                                        <div
                                            :class="tStyles.noticeTooltipTitle"
                                        >
                                            {{ t('System Suggestions') }}
                                        </div>
                                        <ul :class="tStyles.noticeTooltipList">
                                            <li
                                                v-for="code in row.system_notices"
                                                :key="code"
                                            >
                                                {{ noticeLabels[code] ?? code }}
                                            </li>
                                        </ul>
                                    </TooltipContent>
                                </Tooltip>
                            </TooltipProvider>

                            <div :class="tStyles.titleMeta">
                                <div :class="tStyles.titleText">
                                    {{ row.title }}
                                </div>
                                <div
                                    v-if="row.description"
                                    :class="tStyles.descText"
                                >
                                    {{ row.description }}
                                </div>
                            </div>
                        </div>
                    </template>

                    <template #cell-slug="{ row, styles: tStyles }">
                        <span :class="tStyles.monoSlug">/{{ row.slug }}</span>
                    </template>

                    <template #cell-status="{ row }">
                        <Badge :variant="statusBadgeVariant(row.status)">
                            {{ statusLabel(row.status) }}
                        </Badge>
                    </template>

                    <template #cell-views="{ row, styles: tStyles }">
                        <span :class="tStyles.tdMuted">
                            {{ row.views_count ?? 0 }}
                        </span>
                    </template>

                    <template #cell-languages="{ row, styles: tStyles }">
                        <div :class="tStyles.badgeRow">
                            <Badge
                                v-for="loc in row.available_locales ?? []"
                                :key="loc"
                                variant="secondary"
                            >
                                {{ loc.toUpperCase() }}
                            </Badge>
                            <span
                                v-if="
                                    (row.available_locales ?? []).length === 0
                                "
                                :class="tStyles.tdMuted"
                            >
                                -
                            </span>
                        </div>
                    </template>

                    <template #cell-categories="{ row, styles: tStyles }">
                        <div :class="tStyles.badgeRow">
                            <Badge
                                v-for="tag in row.tags ?? []"
                                :key="tag"
                                variant="outline"
                            >
                                {{ tag }}
                            </Badge>
                            <span
                                v-if="(row.tags ?? []).length === 0"
                                :class="tStyles.tdMuted"
                            >
                                -
                            </span>
                        </div>
                    </template>

                    <template #cell-navigation="{ row, styles: tStyles }">
                        <span :class="tStyles.tdMuted">
                            {{ row.header_navigation_name || t('Default') }}
                        </span>
                    </template>

                    <template #cell-seo="{ row, styles: tStyles }">
                        <Badge
                            :variant="row.meta_title ? 'secondary' : 'outline'"
                        >
                            {{
                                row.meta_title
                                    ? t('Configured')
                                    : t('Missing SEO')
                            }}
                        </Badge>
                        <span
                            v-if="row.og_media_type === 'video'"
                            :class="tStyles.tdMuted"
                        >
                            (Video)
                        </span>
                    </template>

                    <template #cell-sections="{ row }">
                        <Badge variant="outline">
                            {{ row.sections?.length ?? 0 }}
                        </Badge>
                    </template>

                    <template #cell-created_by="{ row, styles: tStyles }">
                        <span :class="tStyles.tdMuted">
                            {{ row.created_by_name || t('System') }}
                        </span>
                    </template>

                    <template #cell-updated_by="{ row, styles: tStyles }">
                        <span :class="tStyles.tdMuted">
                            {{ row.updated_by_name || t('System') }}
                        </span>
                    </template>

                    <template #cell-updated_at="{ row, styles: tStyles }">
                        <span :class="tStyles.tdMuted">
                            {{
                                row.updated_at
                                    ? new Date(
                                          row.updated_at,
                                      ).toLocaleDateString()
                                    : '-'
                            }}
                        </span>
                    </template>

                    <template #cell-actions="{ row, styles: tStyles }">
                        <div :class="tStyles.actionsRow">
                            <a
                                v-if="row.status !== 'deleted'"
                                :href="`/${row.slug}`"
                                target="_blank"
                                rel="noopener noreferrer"
                                :class="tStyles.actionLink"
                            >
                                <ExternalLink :class="tStyles.iconXs" />
                            </a>
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                @click="openEditDialog(row)"
                            >
                                <Pencil :class="tStyles.iconXs" />
                            </Button>
                            <Button
                                v-if="row.status === 'deleted'"
                                variant="ghost"
                                size="icon-sm"
                                @click="restoreSinglePage(row)"
                            >
                                <ArchiveRestore :class="tStyles.iconXs" />
                            </Button>
                            <Button
                                v-else
                                variant="ghost"
                                size="icon-sm"
                                @click="deletePage(row)"
                            >
                                <Trash2 :class="tStyles.iconXs" />
                            </Button>
                        </div>
                    </template>
                </CmsDataTable>
            </template>

            <CmsInsightPanel
                v-else-if="activeTab === 'insight'"
                :insights="props.pageInsights"
            />

            <CmsTrackerPanel
                v-else-if="activeTab === 'tracker'"
                :tracker="props.pageTracker"
            />

            <CmsBackupRestorePanel
                v-else-if="activeTab === 'import_export'"
                :pages="props.pages"
                :table-selected-ids="selectedNumericIds"
                @restored="handleRestoredBackup"
                @notify="emit('notify', $event)"
            />
        </div>

        <div :class="styles.footerBar">
            <span :class="styles.rowSub">
                {{
                    activeTargetPage
                        ? `${t('Active target')}: ${activeTargetPage.title} (/${activeTargetPage.slug})`
                        : t('Select a page to inspect or edit.')
                }}
            </span>
            <div :class="styles.footerActions">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!activeTargetPage"
                    @click="openEditDialog()"
                >
                    <Pencil :class="styles.iconXs" />
                    {{ t('Edit') }}
                </Button>
                <Button
                    variant="destructive"
                    size="sm"
                    :disabled="!activeTargetPage"
                    @click="deletePage()"
                >
                    <Trash2 :class="styles.iconXs" />
                    {{ t('Delete Page') }}
                </Button>
            </div>
        </div>

        <CmsPageEditorDialog
            v-model:open="isEditorOpen"
            :page="editingPage"
            :sections-catalog="props.sections"
            :navigations="props.navigations"
            :media="props.media"
            :locales="props.locales"
            :default-sort-order="props.pages.length + 1"
            @saved="handleEditorSaved"
            @update:media="emit('update:media', $event)"
            @notify="emit('notify', $event)"
        />
    </div>
</template>
