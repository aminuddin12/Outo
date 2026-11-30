<script setup lang="ts">
import {
    CheckSquare,
    Download,
    FileJson,
    FileSpreadsheet,
    RotateCcw,
    UploadCloud,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import analyticsConfig from '@/configs/cms/analytics.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { CmsPageRecord } from '@/types';

type ScopeMode = 'all' | 'multiple' | 'single';

type BackupEntry = {
    slug: string;
    title: string;
    status?: string;
    sections?: unknown[];
};

type Props = {
    pages: CmsPageRecord[];
    tableSelectedIds: number[];
};

const props = defineProps<Props>();

const emit = defineEmits<{
    restored: [pages: CmsPageRecord[]];
    notify: [payload: { tone: 'success' | 'error'; message: string }];
}>();

const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(analyticsConfig));

const exportScope = ref<ScopeMode>('all');
const exportSelectedIds = ref<number[]>([]);
const exportSingleId = ref<string>(String(props.pages[0]?.id ?? ''));

const restoreScope = ref<ScopeMode>('all');
const restorePreviewPages = ref<BackupEntry[]>([]);
const restoreRawPages = ref<Record<string, unknown>[]>([]);
const restoreSelectedSlugs = ref<string[]>([]);
const restoreSingleSlug = ref<string>('');
const isWorking = ref(false);

const jsonFileInput = ref<HTMLInputElement | null>(null);
const excelFileInput = ref<HTMLInputElement | null>(null);

const toggleExportId = (
    id: number,
    checked: boolean | 'indeterminate',
): void => {
    if (checked === true && !exportSelectedIds.value.includes(id)) {
        exportSelectedIds.value.push(id);
    } else if (checked !== true) {
        exportSelectedIds.value = exportSelectedIds.value.filter(
            (item) => item !== id,
        );
    }
};

const syncFromTableSelection = (): void => {
    exportScope.value = 'multiple';
    exportSelectedIds.value = [...props.tableSelectedIds];
};

const resolvedExportIds = computed<number[]>(() => {
    if (exportScope.value === 'all') {
        return [];
    }
    if (exportScope.value === 'single') {
        const numeric = Number(exportSingleId.value);

        return Number.isFinite(numeric) && numeric > 0 ? [numeric] : [];
    }

    return exportSelectedIds.value;
});

const downloadJsonBackup = (): void => {
    const params = new URLSearchParams();
    resolvedExportIds.value.forEach((id) => params.append('ids[]', String(id)));
    const query = params.toString();
    window.location.href = query
        ? `/api/v1/cms/pages/backup?${query}`
        : '/api/v1/cms/pages/backup';
};

const downloadExcelExport = (): void => {
    window.location.href = '/api/v1/cms/pages/export';
};

const onJsonFileSelected = async (event: Event): Promise<void> => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) {
        return;
    }

    try {
        const text = await file.text();
        const parsed = JSON.parse(text) as
            | Record<string, unknown>
            | Record<string, unknown>[];
        const pagesList = Array.isArray(parsed)
            ? parsed
            : Array.isArray(parsed.pages)
              ? (parsed.pages as Record<string, unknown>[])
              : [];

        restoreRawPages.value = pagesList;
        restorePreviewPages.value = pagesList.map((entry) => ({
            slug: String(entry.slug ?? ''),
            title: String(entry.title ?? entry.slug ?? ''),
            status: String(entry.status ?? 'published'),
            sections: Array.isArray(entry.sections) ? entry.sections : [],
        }));
        restoreSelectedSlugs.value = restorePreviewPages.value.map(
            (item) => item.slug,
        );
        restoreSingleSlug.value = restorePreviewPages.value[0]?.slug ?? '';
    } catch {
        emit('notify', {
            tone: 'error',
            message: t('Invalid JSON backup file.'),
        });
    } finally {
        if (jsonFileInput.value) {
            jsonFileInput.value.value = '';
        }
    }
};

const toggleRestoreSlug = (
    slug: string,
    checked: boolean | 'indeterminate',
): void => {
    if (checked === true && !restoreSelectedSlugs.value.includes(slug)) {
        restoreSelectedSlugs.value.push(slug);
    } else if (checked !== true) {
        restoreSelectedSlugs.value = restoreSelectedSlugs.value.filter(
            (s) => s !== slug,
        );
    }
};

const executeJsonRestore = async (): Promise<void> => {
    if (restoreRawPages.value.length === 0) {
        return;
    }

    const selectedSlugs =
        restoreScope.value === 'all'
            ? undefined
            : restoreScope.value === 'single'
              ? restoreSingleSlug.value
                  ? [restoreSingleSlug.value]
                  : []
              : restoreSelectedSlugs.value;

    if (
        restoreScope.value !== 'all' &&
        (!selectedSlugs || selectedSlugs.length === 0)
    ) {
        emit('notify', {
            tone: 'error',
            message: t('Select at least one page to restore.'),
        });

        return;
    }

    isWorking.value = true;
    try {
        const response = await fetch('/api/v1/cms/pages/restore', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({
                pages: restoreRawPages.value,
                selected_slugs: selectedSlugs,
            }),
        });

        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsPageRecord[];
            restored_count?: number;
            message?: string;
        };

        if (!response.ok) {
            emit('notify', {
                tone: 'error',
                message: json.message ?? t('Unable to restore backup.'),
            });

            return;
        }

        if (json.data) {
            emit('restored', json.data);
        }

        emit('notify', {
            tone: 'success',
            message: `${t('Restored pages')}: ${json.restored_count ?? 0}`,
        });
    } finally {
        isWorking.value = false;
    }
};

const onExcelFileSelected = async (event: Event): Promise<void> => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) {
        return;
    }

    isWorking.value = true;
    try {
        const formData = new FormData();
        formData.append('file', file);

        const response = await fetch('/api/v1/cms/pages/import', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
            },
            body: formData,
        });

        const json = (await response.json().catch(() => ({}))) as {
            message?: string;
        };

        emit('notify', {
            tone: response.ok ? 'success' : 'error',
            message: json.message ?? t('Import finished.'),
        });
    } finally {
        isWorking.value = false;
        if (excelFileInput.value) {
            excelFileInput.value.value = '';
        }
    }
};
</script>

<template>
    <div :class="styles.panel">
        <div :class="styles.headerBar">
            <div :class="styles.headerInfo">
                <div :class="styles.headerTitle">
                    {{ t('Backup & Restore Pages') }}
                </div>
                <div :class="styles.headerDesc">
                    {{
                        t(
                            'Create full or selective page backups (including translations and sections) or restore any subset of pages.',
                        )
                    }}
                </div>
            </div>
        </div>

        <div :class="styles.scopeCard">
            <div :class="styles.cardPanel">
                <div :class="styles.cardHeaderRow">
                    <div>
                        <div :class="styles.cardTitle">
                            {{ t('Backup Scope') }}
                        </div>
                        <div :class="styles.cardDesc">
                            {{
                                t(
                                    'Choose all pages, multiple checked pages, or a single page to back up.',
                                )
                            }}
                        </div>
                    </div>
                    <Button
                        v-if="props.tableSelectedIds.length > 0"
                        variant="outline"
                        size="sm"
                        @click="syncFromTableSelection"
                    >
                        <CheckSquare :class="styles.iconXs" />
                        {{ t('Use Table Selection') }} ({{
                            props.tableSelectedIds.length
                        }})
                    </Button>
                </div>

                <div :class="styles.switcherGroup">
                    <button
                        type="button"
                        :class="
                            exportScope === 'all'
                                ? styles.switchBtnActive
                                : styles.switchBtnIdle
                        "
                        @click="exportScope = 'all'"
                    >
                        {{ t('All Pages') }} ({{ props.pages.length }})
                    </button>
                    <button
                        type="button"
                        :class="
                            exportScope === 'multiple'
                                ? styles.switchBtnActive
                                : styles.switchBtnIdle
                        "
                        @click="exportScope = 'multiple'"
                    >
                        {{ t('Multiple Pages') }}
                    </button>
                    <button
                        type="button"
                        :class="
                            exportScope === 'single'
                                ? styles.switchBtnActive
                                : styles.switchBtnIdle
                        "
                        @click="exportScope = 'single'"
                    >
                        {{ t('Single Page') }}
                    </button>
                </div>

                <div
                    v-if="exportScope === 'multiple'"
                    :class="styles.selectionList"
                >
                    <label
                        v-for="pageItem in props.pages"
                        :key="pageItem.id"
                        :class="styles.selectionRow"
                    >
                        <span :class="styles.selectionLeft">
                            <Checkbox
                                :model-value="
                                    exportSelectedIds.includes(pageItem.id)
                                "
                                @update:model-value="
                                    toggleExportId(pageItem.id, $event)
                                "
                            />
                            <span :class="styles.selectionTitle">
                                {{ pageItem.title }}
                            </span>
                        </span>
                        <span :class="styles.selectionSlug">
                            /{{ pageItem.slug }}
                        </span>
                    </label>
                </div>

                <div v-if="exportScope === 'single'">
                    <Select v-model="exportSingleId">
                        <SelectTrigger>
                            <SelectValue :placeholder="t('Select a page')" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="pageItem in props.pages"
                                :key="pageItem.id"
                                :value="String(pageItem.id)"
                            >
                                {{ pageItem.title }} (/{{ pageItem.slug }})
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div :class="styles.actionRow">
                    <Button
                        :disabled="
                            exportScope === 'multiple' &&
                            exportSelectedIds.length === 0
                        "
                        @click="downloadJsonBackup"
                    >
                        <FileJson :class="styles.iconSm" />
                        {{ t('Download JSON Backup') }}
                    </Button>
                    <Button variant="outline" @click="downloadExcelExport">
                        <FileSpreadsheet :class="styles.iconSm" />
                        {{ t('Export Excel') }}
                    </Button>
                </div>
            </div>

            <div :class="styles.cardPanel">
                <div>
                    <div :class="styles.cardTitle">
                        {{ t('Restore / Import') }}
                    </div>
                    <div :class="styles.cardDesc">
                        {{
                            t(
                                'Load a JSON backup to restore all pages, multiple pages, or a single page, or import spreadsheets.',
                            )
                        }}
                    </div>
                </div>

                <div :class="styles.uploadZone">
                    <UploadCloud :class="styles.uploadIcon" />
                    <div :class="styles.actionRow">
                        <Button
                            variant="outline"
                            size="sm"
                            @click="jsonFileInput?.click()"
                        >
                            <FileJson :class="styles.iconSm" />
                            {{ t('Load JSON Backup') }}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="excelFileInput?.click()"
                        >
                            <Download :class="styles.iconSm" />
                            {{ t('Import Excel / CSV') }}
                        </Button>
                    </div>
                    <input
                        ref="jsonFileInput"
                        type="file"
                        accept=".json,application/json"
                        :class="styles.hiddenInput"
                        @change="onJsonFileSelected"
                    />
                    <input
                        ref="excelFileInput"
                        type="file"
                        accept=".xlsx,.csv"
                        :class="styles.hiddenInput"
                        @change="onExcelFileSelected"
                    />
                </div>

                <template v-if="restorePreviewPages.length > 0">
                    <div :class="styles.switcherGroup">
                        <button
                            type="button"
                            :class="
                                restoreScope === 'all'
                                    ? styles.switchBtnActive
                                    : styles.switchBtnIdle
                            "
                            @click="restoreScope = 'all'"
                        >
                            {{ t('Restore All') }} ({{
                                restorePreviewPages.length
                            }})
                        </button>
                        <button
                            type="button"
                            :class="
                                restoreScope === 'multiple'
                                    ? styles.switchBtnActive
                                    : styles.switchBtnIdle
                            "
                            @click="restoreScope = 'multiple'"
                        >
                            {{ t('Multiple') }}
                        </button>
                        <button
                            type="button"
                            :class="
                                restoreScope === 'single'
                                    ? styles.switchBtnActive
                                    : styles.switchBtnIdle
                            "
                            @click="restoreScope = 'single'"
                        >
                            {{ t('Single') }}
                        </button>
                    </div>

                    <div
                        v-if="restoreScope === 'multiple'"
                        :class="styles.selectionList"
                    >
                        <label
                            v-for="item in restorePreviewPages"
                            :key="item.slug"
                            :class="styles.selectionRow"
                        >
                            <span :class="styles.selectionLeft">
                                <Checkbox
                                    :model-value="
                                        restoreSelectedSlugs.includes(item.slug)
                                    "
                                    @update:model-value="
                                        toggleRestoreSlug(item.slug, $event)
                                    "
                                />
                                <span :class="styles.selectionTitle">
                                    {{ item.title }}
                                </span>
                            </span>
                            <Badge variant="outline"> /{{ item.slug }} </Badge>
                        </label>
                    </div>

                    <div v-if="restoreScope === 'single'">
                        <Select v-model="restoreSingleSlug">
                            <SelectTrigger>
                                <SelectValue
                                    :placeholder="t('Choose page to restore')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="item in restorePreviewPages"
                                    :key="item.slug"
                                    :value="item.slug"
                                >
                                    {{ item.title }} (/{{ item.slug }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.actionRow">
                        <Button
                            :disabled="isWorking"
                            @click="executeJsonRestore"
                        >
                            <RotateCcw :class="styles.iconSm" />
                            {{
                                isWorking
                                    ? t('Restoring...')
                                    : t('Restore Selected Backup')
                            }}
                        </Button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
