<script setup lang="ts">
import { computed, ref, useId } from 'vue';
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
import type { MainTableData } from '@/types';

type Props = {
    table: MainTableData;
    density?: keyof typeof tablesConfig.variants.density;
};

const props = withDefaults(defineProps<Props>(), {
    density: 'comfortable',
});

const styles = computed(() =>
    resolveSlotClasses(tablesConfig, {
        density: props.density,
    }),
);

const captionId = `table-caption-${useId()}`;
const searchQuery = ref('');
const statusFilter = ref('all');
const selectedIds = ref<string[]>([]);

const availableStatuses = computed<string[]>(() => {
    const unique = new Set(props.table.rows.map((row) => row.status));

    return Array.from(unique);
});

const filteredRows = computed(() => {
    const keyword = searchQuery.value.trim().toLowerCase();

    return props.table.rows.filter((row) => {
        const matchesStatus =
            statusFilter.value === 'all' || row.status === statusFilter.value;

        if (!matchesStatus) {
            return false;
        }

        if (!keyword) {
            return true;
        }

        return (
            row.name.toLowerCase().includes(keyword) ||
            row.meta.toLowerCase().includes(keyword) ||
            row.category.toLowerCase().includes(keyword)
        );
    });
});

const allFilteredSelected = computed<boolean>(
    () =>
        filteredRows.value.length > 0 &&
        filteredRows.value.every((row) => selectedIds.value.includes(row.id)),
);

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
        selectedIds.value = filteredRows.value.map((row) => row.id);

        return;
    }

    selectedIds.value = [];
};

const clearFilters = (): void => {
    searchQuery.value = '';
    statusFilter.value = 'all';
    selectedIds.value = [];
};
</script>

<template>
    <Card :class="styles.card">
        <CardHeader :class="styles.header">
            <div :class="styles.headerTitleRow">
                <CardTitle>{{ props.table.caption }}</CardTitle>
                <Badge variant="secondary">{{ filteredRows.length }}</Badge>
            </div>

            <div :class="styles.controls">
                <Input
                    v-model="searchQuery"
                    type="search"
                    aria-label="Filter table rows"
                    placeholder="Filter rows..."
                    :class="styles.searchInput"
                />
                <Select v-model="statusFilter">
                    <SelectTrigger
                        aria-label="Filter by status"
                        :class="styles.statusSelect"
                    >
                        <SelectValue placeholder="All statuses" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All statuses</SelectItem>
                        <SelectItem
                            v-for="status in availableStatuses"
                            :key="status"
                            :value="status"
                        >
                            {{ status }}
                        </SelectItem>
                    </SelectContent>
                </Select>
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
                                    :model-value="allFilteredSelected"
                                    aria-label="Select all visible rows"
                                    @update:model-value="toggleAll"
                                />
                            </th>
                            <th
                                v-for="column in props.table.columns"
                                :key="column"
                                scope="col"
                                :class="styles.th"
                            >
                                {{ column }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="filteredRows.length === 0">
                            <td
                                :colspan="props.table.columns.length + 1"
                                :class="styles.emptyCell"
                            >
                                No matching records found.
                            </td>
                        </tr>
                        <tr
                            v-for="row in filteredRows"
                            :key="row.id"
                            :class="styles.tr"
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
                            <th scope="row" :class="styles.rowHeader">
                                <div :class="styles.nameCell">
                                    <span>{{ row.name }}</span>
                                    <InfoTooltip
                                        :title="row.name"
                                        :description="row.hint"
                                        :label="`Details for ${row.name}`"
                                    />
                                </div>
                            </th>
                            <td :class="styles.td">
                                <code :class="styles.metaCode">{{
                                    row.meta
                                }}</code>
                            </td>
                            <td :class="styles.td">{{ row.category }}</td>
                            <td :class="styles.td">
                                <Badge :variant="row.statusTone">
                                    {{ row.status }}
                                </Badge>
                            </td>
                            <td :class="styles.td">{{ row.updated }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </CardContent>

        <CardFooter :class="styles.footer">
            <span>{{ selectedIds.length }} selected</span>
            <Button
                v-if="
                    searchQuery ||
                    statusFilter !== 'all' ||
                    selectedIds.length > 0
                "
                type="button"
                variant="ghost"
                size="sm"
                @click="clearFilters"
            >
                Reset selection
            </Button>
        </CardFooter>
    </Card>
</template>
