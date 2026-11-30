<script setup lang="ts" generic="T extends Record<string, any>">
import {
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Columns3,
    Filter,
    Search,
    X,
} from '@lucide/vue';
import {
    PopoverContent,
    PopoverPortal,
    PopoverRoot,
    PopoverTrigger,
} from 'reka-ui';
import { computed, reactive, ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import tableConfig from '@/configs/cms/table.json';
import { resolveSlotClasses } from '@/lib/variantConfig';

export type CmsDataColumnDef<TRow = Record<string, any>> = {
    key: string;
    label: string;
    filterable?: boolean;
    hideable?: boolean;
    defaultVisible?: boolean;
    alignRight?: boolean;
    predefinedOptions?: string[];
    filterValue?: (row: TRow) => string | string[];
    filterOptionLabel?: (value: string) => string;
};

type Props = {
    rows: T[];
    columns: CmsDataColumnDef<T>[];
    rowKey?: string;
    selectable?: boolean;
    selectedIds?: (number | string)[];
    searchFields?: (keyof T | ((row: T) => string))[];
    density?: keyof typeof tableConfig.variants.density;
    initialPerPage?: number;
    pageSizeOptions?: number[];
    searchPlaceholder?: string;
};

const props = withDefaults(defineProps<Props>(), {
    rowKey: 'id',
    selectable: true,
    selectedIds: () => [],
    searchFields: () => [],
    density: 'comfortable',
    initialPerPage: 25,
    pageSizeOptions: () => [25, 50, 100, 250],
    searchPlaceholder: 'Search...',
});

const emit = defineEmits<{
    'update:selectedIds': [ids: (number | string)[]];
}>();

const { t } = useI18n();
const styles = computed(() =>
    resolveSlotClasses(tableConfig, {
        density: props.density,
    }),
);

const searchQuery = ref('');
const perPage = ref<string>(String(props.initialPerPage));
const currentPage = ref(1);
const columnFilters = reactive<Record<string, string[]>>({});
const headerFilterSearch = reactive<Record<string, string>>({});
const visibleColumns = reactive<Record<string, boolean>>({});

watch(
    () => props.columns,
    (cols) => {
        cols.forEach((col) => {
            if (visibleColumns[col.key] === undefined) {
                visibleColumns[col.key] = col.defaultVisible ?? true;
            }
        });
    },
    { immediate: true },
);

const activeColumns = computed(() =>
    props.columns.filter((col) => visibleColumns[col.key] !== false),
);

const extractColumnValues = (row: T, col: CmsDataColumnDef<T>): string[] => {
    if (col.filterValue) {
        const result = col.filterValue(row);

        return Array.isArray(result) ? result : [result];
    }

    const raw = row[col.key];
    if (Array.isArray(raw)) {
        return raw.map((item) => String(item));
    }
    if (raw === null || raw === undefined || raw === '') {
        return ['-'];
    }

    return [String(raw)];
};

const optionsByColumn = computed<
    Record<string, { value: string; label: string; count: number }[]>
>(() => {
    const map: Record<
        string,
        { value: string; label: string; count: number }[]
    > = {};

    props.columns.forEach((col) => {
        if (!col.filterable) {
            return;
        }

        const counts = new Map<string, number>();
        (col.predefinedOptions ?? []).forEach((opt) => {
            if (!counts.has(opt)) {
                counts.set(opt, 0);
            }
        });

        props.rows.forEach((row) => {
            const values = extractColumnValues(row, col);
            values.forEach((val) => {
                counts.set(val, (counts.get(val) ?? 0) + 1);
            });
        });

        const searchTerm = (headerFilterSearch[col.key] ?? '')
            .trim()
            .toLowerCase();

        map[col.key] = Array.from(counts.entries())
            .map(([value, count]) => ({
                value,
                label: col.filterOptionLabel
                    ? col.filterOptionLabel(value)
                    : value,
                count,
            }))
            .filter(
                (item) =>
                    searchTerm === '' ||
                    item.label.toLowerCase().includes(searchTerm) ||
                    item.value.toLowerCase().includes(searchTerm),
            );
    });

    return map;
});

const toggleFilterOption = (colKey: string, value: string): void => {
    const current = columnFilters[colKey] ?? [];
    if (current.includes(value)) {
        columnFilters[colKey] = current.filter((v) => v !== value);
    } else {
        columnFilters[colKey] = [...current, value];
    }
    currentPage.value = 1;
};

const clearColumnFilter = (colKey: string): void => {
    columnFilters[colKey] = [];
    headerFilterSearch[colKey] = '';
    currentPage.value = 1;
};

const clearAllFilters = (): void => {
    Object.keys(columnFilters).forEach((key) => {
        columnFilters[key] = [];
    });
    Object.keys(headerFilterSearch).forEach((key) => {
        headerFilterSearch[key] = '';
    });
    searchQuery.value = '';
    currentPage.value = 1;
};

const activeFilterCount = computed(() =>
    Object.values(columnFilters).reduce(
        (sum, values) => sum + (values?.length ?? 0),
        0,
    ),
);

const filteredRows = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.rows.filter((row) => {
        for (const col of props.columns) {
            const selectedValues = columnFilters[col.key] ?? [];
            if (selectedValues.length > 0) {
                const rowValues = extractColumnValues(row, col);
                const hasMatch = selectedValues.some((val) =>
                    rowValues.includes(val),
                );
                if (!hasMatch) {
                    return false;
                }
            }
        }

        if (query !== '') {
            if (props.searchFields.length > 0) {
                return props.searchFields.some((field) => {
                    const resolved =
                        typeof field === 'function'
                            ? field(row)
                            : String(row[field] ?? '');

                    return resolved.toLowerCase().includes(query);
                });
            }

            return Object.values(row).some((val) =>
                String(val ?? '')
                    .toLowerCase()
                    .includes(query),
            );
        }

        return true;
    });
});

watch(perPage, () => {
    currentPage.value = 1;
});

const pageSize = computed(() => Math.max(Number(perPage.value) || 25, 1));
const totalPages = computed(() =>
    Math.max(Math.ceil(filteredRows.value.length / pageSize.value), 1),
);
const safeCurrentPage = computed(() =>
    Math.min(currentPage.value, totalPages.value),
);

const paginatedRows = computed(() => {
    const start = (safeCurrentPage.value - 1) * pageSize.value;

    return filteredRows.value.slice(start, start + pageSize.value);
});

const getRowId = (row: T): number | string =>
    row[props.rowKey] as number | string;

const allVisibleSelected = computed(
    () =>
        paginatedRows.value.length > 0 &&
        paginatedRows.value.every((row) =>
            props.selectedIds.includes(getRowId(row)),
        ),
);

const toggleAllVisible = (checked: boolean | 'indeterminate'): void => {
    if (checked === true) {
        const merged = Array.from(
            new Set([
                ...props.selectedIds,
                ...paginatedRows.value.map((row) => getRowId(row)),
            ]),
        );
        emit('update:selectedIds', merged);
    } else {
        const visibleSet = new Set(
            paginatedRows.value.map((row) => getRowId(row)),
        );
        emit(
            'update:selectedIds',
            props.selectedIds.filter((id) => !visibleSet.has(id)),
        );
    }
};

const toggleRowSelection = (
    id: number | string,
    checked: boolean | 'indeterminate',
): void => {
    if (checked === true && !props.selectedIds.includes(id)) {
        emit('update:selectedIds', [...props.selectedIds, id]);
    } else if (checked !== true) {
        emit(
            'update:selectedIds',
            props.selectedIds.filter((item) => item !== id),
        );
    }
};
</script>

<template>
    <div :class="styles.root">
        <div :class="styles.topBar">
            <div :class="styles.topLeft">
                <div :class="styles.searchWrap">
                    <Search :class="styles.searchIcon" />
                    <Input
                        v-model="searchQuery"
                        :class="styles.searchInput"
                        :placeholder="searchPlaceholder"
                    />
                </div>
                <slot name="toolbar" />
            </div>

            <div :class="styles.topRight">
                <div :class="styles.perPageWrap">
                    <span :class="styles.perPageLabel">{{ t('Rows') }}</span>
                    <Select v-model="perPage">
                        <SelectTrigger :class="styles.perPageTrigger">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="optionSize in props.pageSizeOptions"
                                :key="optionSize"
                                :value="String(optionSize)"
                            >
                                {{ optionSize }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <PopoverRoot>
                    <PopoverTrigger as-child>
                        <Button variant="outline" size="sm">
                            <Columns3 :class="styles.iconSm" />
                            <span>{{ t('Columns') }}</span>
                            <ChevronDown :class="styles.iconXs" />
                        </Button>
                    </PopoverTrigger>
                    <PopoverPortal>
                        <PopoverContent
                            align="end"
                            :side-offset="6"
                            :class="styles.colTogglePopover"
                        >
                            <div :class="styles.colToggleTitle">
                                {{ t('Visible Columns') }}
                            </div>
                            <label
                                v-for="col in props.columns.filter(
                                    (c) => c.hideable !== false,
                                )"
                                :key="col.key"
                                :class="styles.colToggleItem"
                            >
                                <Checkbox
                                    :model-value="
                                        visibleColumns[col.key] !== false
                                    "
                                    @update:model-value="
                                        visibleColumns[col.key] =
                                            $event === true
                                    "
                                />
                                <span>{{ col.label }}</span>
                            </label>
                        </PopoverContent>
                    </PopoverPortal>
                </PopoverRoot>
            </div>
        </div>

        <div v-if="activeFilterCount > 0" :class="styles.activeFilterBar">
            <span :class="styles.activeFilterText">
                {{ t('Active Filters') }} ({{ activeFilterCount }})
            </span>
            <template v-for="col in props.columns" :key="col.key">
                <Badge
                    v-if="(columnFilters[col.key] ?? []).length > 0"
                    variant="secondary"
                    :class="styles.activeFilterChip"
                >
                    <span>{{ col.label }}:</span>
                    <span>
                        {{
                            (columnFilters[col.key] ?? [])
                                .map((v) =>
                                    col.filterOptionLabel
                                        ? col.filterOptionLabel(v)
                                        : v,
                                )
                                .join(', ')
                        }}
                    </span>
                    <button type="button" @click="clearColumnFilter(col.key)">
                        <X :class="styles.iconXs" />
                    </button>
                </Badge>
            </template>
            <Button variant="ghost" size="sm" @click="clearAllFilters">
                {{ t('Clear Filters') }}
            </Button>
        </div>

        <div :class="styles.tableCard">
            <div :class="styles.tableScroll">
                <table :class="styles.table">
                    <thead :class="styles.thead">
                        <tr>
                            <th
                                v-if="props.selectable"
                                :class="styles.thCheckbox"
                            >
                                <Checkbox
                                    :model-value="allVisibleSelected"
                                    @update:model-value="toggleAllVisible"
                                />
                            </th>
                            <th
                                v-for="col in activeColumns"
                                :key="col.key"
                                :class="
                                    col.alignRight
                                        ? styles.thActions
                                        : styles.th
                                "
                            >
                                <PopoverRoot v-if="col.filterable">
                                    <PopoverTrigger as-child>
                                        <button
                                            type="button"
                                            :class="styles.thButton"
                                        >
                                            <span>{{ col.label }}</span>
                                            <span
                                                v-if="
                                                    (
                                                        columnFilters[
                                                            col.key
                                                        ] ?? []
                                                    ).length > 0
                                                "
                                                :class="
                                                    styles.thActiveIndicator
                                                "
                                            />
                                            <Filter :class="styles.iconXs" />
                                        </button>
                                    </PopoverTrigger>
                                    <PopoverPortal>
                                        <PopoverContent
                                            align="start"
                                            :side-offset="6"
                                            :class="styles.filterPopover"
                                        >
                                            <div
                                                :class="styles.filterSearchWrap"
                                            >
                                                <Search
                                                    :class="
                                                        styles.filterSearchIcon
                                                    "
                                                />
                                                <Input
                                                    v-model="
                                                        headerFilterSearch[
                                                            col.key
                                                        ]
                                                    "
                                                    :class="
                                                        styles.filterSearchInput
                                                    "
                                                    :placeholder="
                                                        t('Filter options...')
                                                    "
                                                />
                                            </div>
                                            <div
                                                :class="
                                                    styles.filterOptionsList
                                                "
                                            >
                                                <label
                                                    v-for="option in optionsByColumn[
                                                        col.key
                                                    ] ?? []"
                                                    :key="option.value"
                                                    :class="
                                                        styles.filterOptionItem
                                                    "
                                                >
                                                    <span
                                                        :class="
                                                            styles.filterOptionLeft
                                                        "
                                                    >
                                                        <Checkbox
                                                            :model-value="
                                                                (
                                                                    columnFilters[
                                                                        col.key
                                                                    ] ?? []
                                                                ).includes(
                                                                    option.value,
                                                                )
                                                            "
                                                            @update:model-value="
                                                                toggleFilterOption(
                                                                    col.key,
                                                                    option.value,
                                                                )
                                                            "
                                                        />
                                                        <span
                                                            :class="
                                                                styles.filterOptionLabel
                                                            "
                                                        >
                                                            {{ option.label }}
                                                        </span>
                                                    </span>
                                                    <span
                                                        :class="
                                                            styles.filterOptionCount
                                                        "
                                                    >
                                                        {{ option.count }}
                                                    </span>
                                                </label>
                                                <div
                                                    v-if="
                                                        (
                                                            optionsByColumn[
                                                                col.key
                                                            ] ?? []
                                                        ).length === 0
                                                    "
                                                    :class="styles.filterEmpty"
                                                >
                                                    {{
                                                        t('No matching options')
                                                    }}
                                                </div>
                                            </div>
                                            <div :class="styles.filterFooter">
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    @click="
                                                        clearColumnFilter(
                                                            col.key,
                                                        )
                                                    "
                                                >
                                                    {{ t('All') }}
                                                </Button>
                                                <span
                                                    :class="
                                                        styles.filterOptionCount
                                                    "
                                                >
                                                    {{
                                                        (
                                                            columnFilters[
                                                                col.key
                                                            ] ?? []
                                                        ).length
                                                    }}
                                                    {{ t('selected') }}
                                                </span>
                                            </div>
                                        </PopoverContent>
                                    </PopoverPortal>
                                </PopoverRoot>
                                <span v-else>{{ col.label }}</span>
                            </th>
                        </tr>
                    </thead>

                    <tbody :class="styles.tbody">
                        <tr
                            v-for="row in paginatedRows"
                            :key="getRowId(row)"
                            :class="styles.tr"
                        >
                            <td v-if="props.selectable" :class="styles.td">
                                <Checkbox
                                    :model-value="
                                        props.selectedIds.includes(
                                            getRowId(row),
                                        )
                                    "
                                    @update:model-value="
                                        toggleRowSelection(
                                            getRowId(row),
                                            $event,
                                        )
                                    "
                                />
                            </td>
                            <td
                                v-for="col in activeColumns"
                                :key="col.key"
                                :class="styles.td"
                            >
                                <slot
                                    :name="`cell-${col.key}`"
                                    :row="row"
                                    :styles="styles"
                                >
                                    {{ row[col.key] ?? '-' }}
                                </slot>
                            </td>
                        </tr>
                        <tr v-if="paginatedRows.length === 0">
                            <td
                                :colspan="
                                    activeColumns.length +
                                    (props.selectable ? 1 : 0)
                                "
                                :class="styles.emptyCell"
                            >
                                {{ t('No matching records found.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div :class="styles.paginationRow">
            <span :class="styles.paginationInfo">
                {{ t('Showing') }} {{ paginatedRows.length }} {{ t('of') }}
                {{ filteredRows.length }} ({{ t('Page') }}
                {{ safeCurrentPage }} / {{ totalPages }})
            </span>
            <div :class="styles.paginationControls">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="safeCurrentPage <= 1"
                    @click="currentPage = Math.max(1, safeCurrentPage - 1)"
                >
                    <ChevronLeft :class="styles.iconSm" />
                    {{ t('Prev') }}
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="safeCurrentPage >= totalPages"
                    @click="
                        currentPage = Math.min(totalPages, safeCurrentPage + 1)
                    "
                >
                    {{ t('Next') }}
                    <ChevronRight :class="styles.iconSm" />
                </Button>
            </div>
        </div>
    </div>
</template>
