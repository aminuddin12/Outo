<script setup lang="ts">
import {
    ChevronLeft,
    ChevronRight,
    Columns3,
    Filter,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { computed, reactive, ref, useId, watch } from 'vue';
import { DynamicDataEditor } from '@/components/main/editor';
import { InfoTooltip } from '@/components/main/tooltip';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import tablesConfig from '@/configs/main/tables.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    EditorFieldSchema,
    MainTableData,
    MainTableRow,
    MainTableStatusTone,
    MainTableWidgetConfig,
} from '@/types';

type Props = {
    table: MainTableData;
    density?: keyof typeof tablesConfig.variants.density;
    tableConfig?: MainTableWidgetConfig | null;
};

const props = withDefaults(defineProps<Props>(), {
    density: 'comfortable',
    tableConfig: null,
});

const emit = defineEmits<{
    updateConfig: [config: MainTableWidgetConfig];
}>();

const styles = computed(() =>
    resolveSlotClasses(tablesConfig, {
        density: props.density,
    }),
);

type ColumnKey = 'name' | 'meta' | 'category' | 'status' | 'updated';

const columnDefs = computed<{ key: ColumnKey; label: string }[]>(() => [
    { key: 'name', label: props.table.columns[0] ?? 'Name' },
    { key: 'meta', label: 'Path / Meta' },
    { key: 'category', label: props.table.columns[1] ?? 'Category' },
    { key: 'status', label: props.table.columns[2] ?? 'Status' },
    { key: 'updated', label: props.table.columns[3] ?? 'Updated' },
]);

const captionId = `table-caption-${useId()}`;
const localRows = ref<MainTableRow[]>([]);
const searchQuery = ref('');
const statusFilter = ref('all');
const showColumnFilters = ref(false);
const columnFilters = reactive<Record<ColumnKey, string>>({
    name: '',
    meta: '',
    category: '',
    status: '',
    updated: '',
});
const visibleColumns = ref<ColumnKey[]>(
    (props.tableConfig?.visibleColumns as ColumnKey[] | undefined) ?? [
        'name',
        'meta',
        'category',
        'status',
        'updated',
    ],
);
const pageSize = ref<number>(props.tableConfig?.pageSize ?? 5);
const currentPage = ref<number>(1);
const selectedIds = ref<string[]>([]);
const stripedRows = ref<boolean>(props.tableConfig?.striped ?? true);

const editDialogOpen = ref(false);
const editMode = ref<'single' | 'bulk'>('single');
const editingDraft = ref<Record<string, unknown>>({});

watch(
    () => props.table.rows,
    (rows) => {
        localRows.value = rows.map((row) => ({ ...row }));
        currentPage.value = 1;
        selectedIds.value = [];
    },
    { immediate: true, deep: true },
);

const availableStatuses = computed<string[]>(() => {
    const unique = new Set(localRows.value.map((row) => row.status));

    return Array.from(unique);
});

const filteredRows = computed<MainTableRow[]>(() => {
    const keyword = searchQuery.value.trim().toLowerCase();

    return localRows.value.filter((row) => {
        if (statusFilter.value !== 'all' && row.status !== statusFilter.value) {
            return false;
        }

        if (keyword) {
            const matchesKeyword =
                row.name.toLowerCase().includes(keyword) ||
                row.meta.toLowerCase().includes(keyword) ||
                row.category.toLowerCase().includes(keyword) ||
                row.status.toLowerCase().includes(keyword);

            if (!matchesKeyword) {
                return false;
            }
        }

        for (const col of columnDefs.value) {
            const colFilter = columnFilters[col.key].trim().toLowerCase();
            if (
                colFilter &&
                !String(row[col.key]).toLowerCase().includes(colFilter)
            ) {
                return false;
            }
        }

        return true;
    });
});

const totalPages = computed<number>(() =>
    Math.max(1, Math.ceil(filteredRows.value.length / pageSize.value)),
);

const paginatedRows = computed<MainTableRow[]>(() => {
    const safePage = Math.min(currentPage.value, totalPages.value);
    const start = (safePage - 1) * pageSize.value;

    return filteredRows.value.slice(start, start + pageSize.value);
});

const allPageSelected = computed<boolean>(
    () =>
        paginatedRows.value.length > 0 &&
        paginatedRows.value.every((row) => selectedIds.value.includes(row.id)),
);

const isColumnVisible = (key: ColumnKey): boolean =>
    visibleColumns.value.includes(key);

const toggleColumnVisibility = (key: ColumnKey): void => {
    if (isColumnVisible(key)) {
        if (visibleColumns.value.length <= 1) {
            return;
        }
        visibleColumns.value = visibleColumns.value.filter(
            (item) => item !== key,
        );
    } else {
        visibleColumns.value = [...visibleColumns.value, key];
    }

    emit('updateConfig', {
        visibleColumns: visibleColumns.value,
        pageSize: pageSize.value,
        striped: stripedRows.value,
    });
};

const handlePageSizeChange = (value: unknown): void => {
    const parsed = Number(value);
    if (!Number.isNaN(parsed) && parsed > 0) {
        pageSize.value = parsed;
        currentPage.value = 1;
        emit('updateConfig', {
            visibleColumns: visibleColumns.value,
            pageSize: pageSize.value,
            striped: stripedRows.value,
        });
    }
};

const toggleRow = (id: string, checked: boolean | 'indeterminate'): void => {
    if (checked === true) {
        if (!selectedIds.value.includes(id)) {
            selectedIds.value = [...selectedIds.value, id];
        }

        return;
    }

    selectedIds.value = selectedIds.value.filter((item) => item !== id);
};

const toggleAll = (checked: boolean | 'indeterminate'): void => {
    if (checked === true) {
        const pageIds = paginatedRows.value.map((row) => row.id);
        selectedIds.value = Array.from(
            new Set([...selectedIds.value, ...pageIds]),
        );

        return;
    }

    const pageSet = new Set(paginatedRows.value.map((row) => row.id));
    selectedIds.value = selectedIds.value.filter((id) => !pageSet.has(id));
};

const clearFilters = (): void => {
    searchQuery.value = '';
    statusFilter.value = 'all';
    selectedIds.value = [];
    currentPage.value = 1;
    Object.keys(columnFilters).forEach((key) => {
        columnFilters[key as ColumnKey] = '';
    });
};

const rowEditorFields = computed<EditorFieldSchema[]>(() => [
    { name: 'name', label: 'Record Name', type: 'text', required: true },
    { name: 'meta', label: 'Path / Meta', type: 'text' },
    { name: 'category', label: 'Category', type: 'text' },
    {
        name: 'status',
        label: 'Status',
        type: 'select',
        options: [
            { value: 'Published', label: 'Published' },
            { value: 'Active', label: 'Active' },
            { value: 'Draft', label: 'Draft' },
            { value: 'Paused', label: 'Paused' },
        ],
    },
    { name: 'hint', label: 'Summary Hint', type: 'text', colSpan: 2 },
    {
        name: 'notes',
        label: 'Rich Content Notes',
        type: 'richtext',
        preset: 'article',
        colSpan: 2,
    },
]);

const bulkEditorFields: EditorFieldSchema[] = [
    { name: 'category', label: 'Set Category (optional)', type: 'text' },
    {
        name: 'status',
        label: 'Set Status',
        type: 'select',
        options: [
            { value: 'Published', label: 'Published' },
            { value: 'Active', label: 'Active' },
            { value: 'Draft', label: 'Draft' },
            { value: 'Paused', label: 'Paused' },
        ],
    },
];

const openRowEditor = (row: MainTableRow): void => {
    editMode.value = 'single';
    editingDraft.value = { ...row };
    editDialogOpen.value = true;
};

const openBulkEditor = (): void => {
    editMode.value = 'bulk';
    editingDraft.value = { category: '', status: 'Active' };
    editDialogOpen.value = true;
};

const handleEditorSubmit = (payload: Record<string, unknown>): void => {
    if (editMode.value === 'single') {
        const targetId = String(payload.id ?? '');
        const statusValue = String(payload.status ?? 'Active');
        const tone: MainTableStatusTone =
            statusValue === 'Draft' ? 'outline' : 'default';

        localRows.value = localRows.value.map((row) =>
            row.id === targetId
                ? {
                      ...row,
                      name: String(payload.name ?? row.name),
                      meta: String(payload.meta ?? row.meta),
                      category: String(payload.category ?? row.category),
                      status: statusValue,
                      statusTone: tone,
                      hint: String(payload.hint ?? row.hint),
                      notes: String(payload.notes ?? row.notes ?? ''),
                      updated: 'just now',
                  }
                : row,
        );

        return;
    }

    const selectedSet = new Set(selectedIds.value);
    const nextStatus = String(payload.status ?? '');
    const nextCategory = String(payload.category ?? '').trim();

    localRows.value = localRows.value.map((row) => {
        if (!selectedSet.has(row.id)) {
            return row;
        }

        const resolvedStatus = nextStatus || row.status;

        return {
            ...row,
            category: nextCategory || row.category,
            status: resolvedStatus,
            statusTone: resolvedStatus === 'Draft' ? 'outline' : 'default',
            updated: 'just now',
        };
    });
    selectedIds.value = [];
};

const handleBulkDelete = (): void => {
    const selectedSet = new Set(selectedIds.value);
    localRows.value = localRows.value.filter((row) => !selectedSet.has(row.id));
    selectedIds.value = [];
    currentPage.value = 1;
};
</script>

<template>
    <Card :class="styles.card">
        <CardHeader :class="styles.header">
            <div :class="styles.headerTop">
                <div :class="styles.headerTitleRow">
                    <CardTitle>{{ $t(props.table.caption) }}</CardTitle>
                    <Badge variant="secondary">{{ filteredRows.length }}</Badge>
                </div>

                <div :class="styles.controls">
                    <Input
                        v-model="searchQuery"
                        type="search"
                        :aria-label="$t('Filter table rows')"
                        :placeholder="$t('Search all columns...')"
                        :class="styles.searchInput"
                        @update:model-value="currentPage = 1"
                    />
                    <Select
                        v-model="statusFilter"
                        @update:model-value="currentPage = 1"
                    >
                        <SelectTrigger
                            :aria-label="$t('Filter by status')"
                            :class="styles.statusSelect"
                        >
                            <SelectValue :placeholder="$t('All statuses')" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">{{
                                $t('All statuses')
                            }}</SelectItem>
                            <SelectItem
                                v-for="status in availableStatuses"
                                :key="status"
                                :value="status"
                            >
                                {{ $t(status) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <Button
                        type="button"
                        :variant="showColumnFilters ? 'default' : 'outline'"
                        size="sm"
                        :aria-label="$t('Toggle per-column filters')"
                        @click="showColumnFilters = !showColumnFilters"
                    >
                        <Filter :class="styles.iconSmall" />
                        <span>{{ $t('Columns Filter') }}</span>
                    </Button>

                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                :aria-label="$t('Toggle visible columns')"
                            >
                                <Columns3 :class="styles.iconSmall" />
                                <span>{{ $t('Columns') }}</span>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuLabel>{{
                                $t('Visible Columns')
                            }}</DropdownMenuLabel>
                            <DropdownMenuSeparator />
                            <DropdownMenuCheckboxItem
                                v-for="col in columnDefs"
                                :key="col.key"
                                :model-value="isColumnVisible(col.key)"
                                @update:model-value="
                                    toggleColumnVisibility(col.key)
                                "
                            >
                                {{ $t(col.label) }}
                            </DropdownMenuCheckboxItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>

            <div v-if="selectedIds.length > 0" :class="styles.bulkBar">
                <span :class="styles.bulkText">
                    {{
                        $t(':count record(s) selected', {
                            count: selectedIds.length,
                        })
                    }}
                </span>
                <div :class="styles.bulkActions">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="openBulkEditor"
                    >
                        <Pencil :class="styles.iconSmall" />
                        <span>{{ $t('Bulk Edit') }}</span>
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        @click="handleBulkDelete"
                    >
                        <Trash2 :class="styles.iconSmall" />
                        <span>{{ $t('Bulk Delete') }}</span>
                    </Button>
                </div>
            </div>
        </CardHeader>

        <CardContent :class="styles.content">
            <div
                tabindex="0"
                role="region"
                :aria-labelledby="captionId"
                :class="styles.tableWrapper"
            >
                <table :class="styles.table">
                    <caption :id="captionId" :class="styles.srOnly">
                        {{ props.table.caption }}
                    </caption>
                    <thead :class="styles.thead">
                        <tr>
                            <th scope="col" :class="styles.thSelect">
                                <Checkbox
                                    :model-value="allPageSelected"
                                    aria-label="Select all visible rows"
                                    @update:model-value="toggleAll"
                                />
                            </th>
                            <th
                                v-for="col in columnDefs"
                                v-show="isColumnVisible(col.key)"
                                :key="col.key"
                                scope="col"
                                :class="styles.th"
                            >
                                {{ $t(col.label) }}
                            </th>
                            <th scope="col" :class="styles.thActions">
                                {{ $t('Actions') }}
                            </th>
                        </tr>
                        <tr v-if="showColumnFilters">
                            <th :class="styles.thFilter" />
                            <th
                                v-for="col in columnDefs"
                                v-show="isColumnVisible(col.key)"
                                :key="`filter-${col.key}`"
                                :class="styles.thFilter"
                            >
                                <Input
                                    v-model="columnFilters[col.key]"
                                    :placeholder="`${$t('Filter')} ${$t(col.label)}...`"
                                    :class="styles.filterInput"
                                    @update:model-value="currentPage = 1"
                                />
                            </th>
                            <th :class="styles.thFilter" />
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="paginatedRows.length === 0">
                            <td
                                :colspan="visibleColumns.length + 2"
                                :class="styles.emptyCell"
                            >
                                {{ $t('No matching records found.') }}
                            </td>
                        </tr>
                        <tr
                            v-for="row in paginatedRows"
                            :key="row.id"
                            :class="[
                                styles.tr,
                                stripedRows ? styles.trStriped : '',
                            ]"
                        >
                            <td :class="styles.td">
                                <Checkbox
                                    :model-value="selectedIds.includes(row.id)"
                                    :aria-label="`Select ${row.name}`"
                                    @update:model-value="
                                        (checked) => toggleRow(row.id, checked)
                                    "
                                />
                            </td>
                            <th
                                v-show="isColumnVisible('name')"
                                scope="row"
                                :class="styles.rowHeader"
                            >
                                <div :class="styles.nameCell">
                                    <span>{{ row.name }}</span>
                                    <InfoTooltip
                                        :title="row.name"
                                        :description="row.hint"
                                        :label="
                                            $t('Details for :name', {
                                                name: row.name,
                                            })
                                        "
                                    />
                                </div>
                            </th>
                            <td
                                v-show="isColumnVisible('meta')"
                                :class="styles.td"
                            >
                                <code :class="styles.metaCode">{{
                                    row.meta
                                }}</code>
                            </td>
                            <td
                                v-show="isColumnVisible('category')"
                                :class="styles.td"
                            >
                                {{ $t(row.category) }}
                            </td>
                            <td
                                v-show="isColumnVisible('status')"
                                :class="styles.td"
                            >
                                <Badge :variant="row.statusTone">
                                    {{ $t(row.status) }}
                                </Badge>
                            </td>
                            <td
                                v-show="isColumnVisible('updated')"
                                :class="styles.td"
                            >
                                {{ $t(row.updated) }}
                            </td>
                            <td :class="styles.tdActions">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    :aria-label="
                                        $t('Edit :name', { name: row.name })
                                    "
                                    @click="openRowEditor(row)"
                                >
                                    <Pencil :class="styles.iconSmall" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </CardContent>

        <CardFooter :class="styles.footer">
            <div :class="styles.paginationRow">
                <span>{{ $t('Rows:') }}</span>
                <Select
                    :model-value="String(pageSize)"
                    @update:model-value="handlePageSizeChange"
                >
                    <SelectTrigger :class="styles.pageSizeSelect">
                        <SelectValue placeholder="5" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="5">5</SelectItem>
                        <SelectItem value="10">10</SelectItem>
                        <SelectItem value="25">25</SelectItem>
                        <SelectItem value="50">50</SelectItem>
                    </SelectContent>
                </Select>
                <Button
                    v-if="
                        searchQuery ||
                        statusFilter !== 'all' ||
                        selectedIds.length > 0 ||
                        showColumnFilters
                    "
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="clearFilters"
                >
                    {{ $t('Reset filters') }}
                </Button>
            </div>

            <div :class="styles.paginationRow">
                <span>
                    {{
                        $t('Page :current of :total', {
                            current: Math.min(currentPage, totalPages),
                            total: totalPages,
                        })
                    }}
                </span>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    :disabled="currentPage <= 1"
                    :aria-label="$t('Previous page')"
                    @click="currentPage = Math.max(1, currentPage - 1)"
                >
                    <ChevronLeft :class="styles.iconSmall" />
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    :disabled="currentPage >= totalPages"
                    :aria-label="$t('Next page')"
                    @click="currentPage = Math.min(totalPages, currentPage + 1)"
                >
                    <ChevronRight :class="styles.iconSmall" />
                </Button>
            </div>
        </CardFooter>

        <DynamicDataEditor
            v-model:open="editDialogOpen"
            mode="dialog"
            :title="
                editMode === 'single'
                    ? $t('Edit Record Details')
                    : $t('Bulk Edit :count Selected Records', {
                          count: selectedIds.length,
                      })
            "
            :description="
                $t(
                    'Modify fields dynamically or draft formatted notes via Quill.',
                )
            "
            :fields="editMode === 'single' ? rowEditorFields : bulkEditorFields"
            :model-value="editingDraft"
            :submit-label="$t('Apply Update')"
            @submit="handleEditorSubmit"
        />
    </Card>
</template>
