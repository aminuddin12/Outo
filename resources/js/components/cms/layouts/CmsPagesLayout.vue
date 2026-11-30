<script setup lang="ts">
import {
    ChevronLeft,
    ChevronRight,
    Columns3,
    Download,
    ExternalLink,
    Pencil,
    Plus,
    Save,
    Search,
    Trash2,
    Upload,
} from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import workspaceConfig from '@/configs/cms/workspace.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    CmsLayoutConfigData,
    CmsMediaRecord,
    CmsNavigationRecord,
    CmsPageRecord,
} from '@/types';
import MediaUploader from '../builder/MediaUploader.vue';
import GestureMotionDialog from './GestureMotionDialog.vue';

type Props = {
    pages: CmsPageRecord[];
    navigations: CmsNavigationRecord[];
    media: CmsMediaRecord[];
    locales: string[];
    layoutConfig: CmsLayoutConfigData;
};

const props = defineProps<Props>();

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

type TabKey = 'all' | 'published' | 'drafts' | 'seo' | 'transfer';
type ColKey =
    | 'title'
    | 'slug'
    | 'navigation'
    | 'seo'
    | 'status'
    | 'sections'
    | 'updated_at';

const tabs = computed<{ key: TabKey; label: string }[]>(() => [
    { key: 'all', label: t('All Pages') },
    { key: 'published', label: t('Published Live') },
    { key: 'drafts', label: t('Drafts & Hidden') },
    { key: 'seo', label: t('SEO & Translations') },
    { key: 'transfer', label: t('Import / Export') },
]);

const allColumns = computed<{ key: ColKey; label: string }[]>(() => [
    { key: 'title', label: t('Page Title') },
    { key: 'slug', label: t('Slug') },
    { key: 'navigation', label: t('Navigation Preset') },
    { key: 'seo', label: t('SEO Meta') },
    { key: 'status', label: t('Status') },
    { key: 'sections', label: t('Sections') },
    { key: 'updated_at', label: t('Updated') },
]);

const activeTab = ref<TabKey>('all');
const searchQuery = ref('');
const filterStatus = ref<'all' | 'published' | 'draft'>('all');
const filterNavVisibility = ref<'all' | 'visible' | 'hidden'>('all');
const filterPresetId = ref<string>('all');
const filterTag = ref<string>('all');
const currentPage = ref(1);
const perPage = ref('10');
const selectedIds = ref<number[]>([]);
const focusedPageId = ref<number | null>(props.pages[0]?.id ?? null);
const excelImportInput = ref<HTMLInputElement | null>(null);
const isDialogOpen = ref(false);
const isSaving = ref(false);
const dialogSection = ref<'general' | 'seo' | 'translations' | 'media'>(
    'general',
);
const translationLocale = ref<string>(props.locales[0] ?? 'en');

const visibleCols = reactive<Record<ColKey, boolean>>({
    title: true,
    slug: true,
    navigation: true,
    seo: true,
    status: true,
    sections: true,
    updated_at: true,
});

const editDraft = reactive<{
    id: number | null;
    title: string;
    slug: string;
    description: string;
    meta_title: string;
    meta_description: string;
    meta_keywords: string;
    canonical_url: string;
    robots: string;
    og_title: string;
    og_description: string;
    og_image: string;
    is_published: boolean;
    is_nav_visible: boolean;
    sort_order: number;
    header_navigation_id: string;
    footer_navigation_id: string;
    tagsInput: string;
    localizedTitle: string;
    localizedDescription: string;
    localizedMetaTitle: string;
    localizedMetaDescription: string;
}>({
    id: null,
    title: '',
    slug: '',
    description: '',
    meta_title: '',
    meta_description: '',
    meta_keywords: '',
    canonical_url: '',
    robots: 'index,follow',
    og_title: '',
    og_description: '',
    og_image: '',
    is_published: true,
    is_nav_visible: true,
    sort_order: 1,
    header_navigation_id: 'none',
    footer_navigation_id: 'none',
    tagsInput: '',
    localizedTitle: '',
    localizedDescription: '',
    localizedMetaTitle: '',
    localizedMetaDescription: '',
});

const availableTags = computed(() => {
    const tagSet = new Set<string>();
    props.pages.forEach((p) => p.tags?.forEach((t) => tagSet.add(t)));

    return Array.from(tagSet).sort();
});

const filteredPages = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.pages.filter((pageItem) => {
        if (activeTab.value === 'published' && !pageItem.is_published) {
            return false;
        }
        if (
            activeTab.value === 'drafts' &&
            pageItem.is_published &&
            pageItem.is_nav_visible
        ) {
            return false;
        }
        if (filterStatus.value === 'published' && !pageItem.is_published) {
            return false;
        }
        if (filterStatus.value === 'draft' && pageItem.is_published) {
            return false;
        }
        if (
            filterNavVisibility.value === 'visible' &&
            !pageItem.is_nav_visible
        ) {
            return false;
        }
        if (filterNavVisibility.value === 'hidden' && pageItem.is_nav_visible) {
            return false;
        }
        if (
            filterPresetId.value !== 'all' &&
            String(pageItem.header_navigation_id ?? 'none') !==
                filterPresetId.value
        ) {
            return false;
        }
        if (
            filterTag.value !== 'all' &&
            !(pageItem.tags ?? []).includes(filterTag.value)
        ) {
            return false;
        }
        if (query !== '') {
            return (
                pageItem.title.toLowerCase().includes(query) ||
                pageItem.slug.toLowerCase().includes(query) ||
                (pageItem.meta_title ?? '').toLowerCase().includes(query)
            );
        }

        return true;
    });
});

const pageSize = computed(() => Math.max(Number(perPage.value) || 10, 1));
const totalPages = computed(() =>
    Math.max(Math.ceil(filteredPages.value.length / pageSize.value), 1),
);

const paginatedPages = computed(() => {
    const safePage = Math.min(currentPage.value, totalPages.value);
    const start = (safePage - 1) * pageSize.value;

    return filteredPages.value.slice(start, start + pageSize.value);
});

const activeTargetPage = computed<CmsPageRecord | undefined>(() => {
    if (selectedIds.value.length > 0) {
        return props.pages.find((p) => p.id === selectedIds.value[0]);
    }

    return (
        props.pages.find((p) => p.id === focusedPageId.value) ??
        paginatedPages.value[0]
    );
});

const allVisibleSelected = computed(
    () =>
        paginatedPages.value.length > 0 &&
        paginatedPages.value.every((p) => selectedIds.value.includes(p.id)),
);

const toggleAllVisible = (checked: boolean | 'indeterminate'): void => {
    if (checked === true) {
        selectedIds.value = Array.from(
            new Set([
                ...selectedIds.value,
                ...paginatedPages.value.map((p) => p.id),
            ]),
        );
    } else {
        const visibleSet = new Set(paginatedPages.value.map((p) => p.id));
        selectedIds.value = selectedIds.value.filter(
            (id) => !visibleSet.has(id),
        );
    }
};

const toggleRowSelection = (
    id: number,
    checked: boolean | 'indeterminate',
): void => {
    if (checked === true && !selectedIds.value.includes(id)) {
        selectedIds.value.push(id);
    } else if (checked !== true) {
        selectedIds.value = selectedIds.value.filter((item) => item !== id);
    }
};

const loadLocaleTranslations = (
    pageItem: CmsPageRecord,
    locale: string,
): void => {
    translationLocale.value = locale;
    editDraft.localizedTitle =
        pageItem.translations?.title?.[locale] ?? pageItem.title ?? '';
    editDraft.localizedDescription =
        pageItem.translations?.description?.[locale] ??
        pageItem.description ??
        '';
    editDraft.localizedMetaTitle =
        pageItem.translations?.meta_title?.[locale] ??
        pageItem.meta_title ??
        '';
    editDraft.localizedMetaDescription =
        pageItem.translations?.meta_description?.[locale] ??
        pageItem.meta_description ??
        '';
};

const openCreateDialog = (): void => {
    dialogSection.value = 'general';
    Object.assign(editDraft, {
        id: null,
        title: '',
        slug: '',
        description: '',
        meta_title: '',
        meta_description: '',
        meta_keywords: '',
        canonical_url: '',
        robots: 'index,follow',
        og_title: '',
        og_description: '',
        og_image: '',
        is_published: true,
        is_nav_visible: true,
        sort_order: props.pages.length + 1,
        header_navigation_id: 'none',
        footer_navigation_id: 'none',
        tagsInput: '',
        localizedTitle: '',
        localizedDescription: '',
        localizedMetaTitle: '',
        localizedMetaDescription: '',
    });
    isDialogOpen.value = true;
};

const openEditDialog = (pageItem?: CmsPageRecord): void => {
    const target = pageItem ?? activeTargetPage.value;
    if (!target) {
        return;
    }

    focusedPageId.value = target.id;
    dialogSection.value = 'general';
    Object.assign(editDraft, {
        id: target.id,
        title: target.title,
        slug: target.slug,
        description: target.description ?? '',
        meta_title: target.meta_title ?? '',
        meta_description: target.meta_description ?? '',
        meta_keywords: target.meta_keywords ?? '',
        canonical_url: target.canonical_url ?? '',
        robots: target.robots ?? 'index,follow',
        og_title: target.og_title ?? '',
        og_description: target.og_description ?? '',
        og_image: target.og_image ?? '',
        is_published: target.is_published,
        is_nav_visible: target.is_nav_visible,
        sort_order: target.sort_order,
        header_navigation_id: target.header_navigation_id
            ? String(target.header_navigation_id)
            : 'none',
        footer_navigation_id: target.footer_navigation_id
            ? String(target.footer_navigation_id)
            : 'none',
        tagsInput: (target.tags ?? []).join(', '),
    });
    loadLocaleTranslations(target, translationLocale.value);
    isDialogOpen.value = true;
};

const savePage = async (): Promise<void> => {
    isSaving.value = true;
    const isUpdate = editDraft.id !== null;
    const url = isUpdate
        ? `/api/v1/cms/pages/${editDraft.id}`
        : '/api/v1/cms/pages';
    const method = isUpdate ? 'PATCH' : 'POST';

    const tags = editDraft.tagsInput
        .split(',')
        .map((t) => t.trim())
        .filter((t) => t.length > 0);

    try {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({
                title: editDraft.title,
                slug: editDraft.slug,
                description: editDraft.description || null,
                meta_title: editDraft.meta_title || null,
                meta_description: editDraft.meta_description || null,
                meta_keywords: editDraft.meta_keywords || null,
                canonical_url: editDraft.canonical_url || null,
                robots: editDraft.robots || 'index,follow',
                og_title: editDraft.og_title || null,
                og_description: editDraft.og_description || null,
                og_image: editDraft.og_image || null,
                is_published: editDraft.is_published,
                is_nav_visible: editDraft.is_nav_visible,
                sort_order: Number(editDraft.sort_order) || 0,
                header_navigation_id:
                    editDraft.header_navigation_id !== 'none'
                        ? Number(editDraft.header_navigation_id)
                        : null,
                footer_navigation_id:
                    editDraft.footer_navigation_id !== 'none'
                        ? Number(editDraft.footer_navigation_id)
                        : null,
                tags,
            }),
        });

        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsPageRecord;
            message?: string;
        };

        if (!response.ok || !json.data) {
            emit('notify', {
                tone: 'error',
                message: json.message ?? 'Unable to save public page.',
            });

            return;
        }

        const nextPages = isUpdate
            ? props.pages.map((p) => (p.id === json.data?.id ? json.data : p))
            : [...props.pages, json.data];

        emit('update:pages', nextPages);
        emit('notify', {
            tone: 'success',
            message: isUpdate
                ? `Updated "/${json.data.slug}".`
                : `Created "/${json.data.slug}".`,
        });
        isDialogOpen.value = false;
    } catch {
        emit('notify', {
            tone: 'error',
            message: 'Network error saving page.',
        });
    } finally {
        isSaving.value = false;
    }
};

const saveTranslation = async (): Promise<void> => {
    if (!editDraft.id) {
        return;
    }
    isSaving.value = true;
    try {
        const response = await fetch(
            `/api/v1/cms/pages/${editDraft.id}/translations/${translationLocale.value}`,
            {
                method: 'PUT',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    title: editDraft.localizedTitle,
                    description: editDraft.localizedDescription,
                    meta_title: editDraft.localizedMetaTitle,
                    meta_description: editDraft.localizedMetaDescription,
                }),
            },
        );
        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsPageRecord;
            message?: string;
        };

        if (response.ok && json.data) {
            emit(
                'update:pages',
                props.pages.map((p) =>
                    p.id === json.data?.id ? json.data : p,
                ),
            );
            emit('notify', {
                tone: 'success',
                message: `Saved ${translationLocale.value.toUpperCase()} translation.`,
            });
        } else {
            emit('notify', {
                tone: 'error',
                message: json.message ?? 'Unable to save translation.',
            });
        }
    } finally {
        isSaving.value = false;
    }
};

const deletePage = async (pageItem?: CmsPageRecord): Promise<void> => {
    const target = pageItem ?? activeTargetPage.value;
    if (!target) {
        return;
    }

    const response = await fetch(`/api/v1/cms/pages/${target.id}`, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });

    if (response.ok) {
        emit(
            'update:pages',
            props.pages.filter((p) => p.id !== target.id),
        );
        selectedIds.value = selectedIds.value.filter((id) => id !== target.id);
        emit('notify', {
            tone: 'success',
            message: `Deleted page "/${target.slug}".`,
        });
    } else {
        emit('notify', {
            tone: 'error',
            message: 'Unable to delete page.',
        });
    }
};

const runBulkAction = async (
    action: 'publish' | 'unpublish' | 'delete',
): Promise<void> => {
    if (selectedIds.value.length === 0) {
        return;
    }

    const response = await fetch('/api/v1/cms/pages/bulk', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
        },
        body: JSON.stringify({
            action,
            ids: selectedIds.value,
        }),
    });

    if (response.ok) {
        if (action === 'delete') {
            const deletedSet = new Set(selectedIds.value);
            emit(
                'update:pages',
                props.pages.filter((p) => !deletedSet.has(p.id)),
            );
        } else {
            const nextPublished = action === 'publish';
            const selectedSet = new Set(selectedIds.value);
            emit(
                'update:pages',
                props.pages.map((p) =>
                    selectedSet.has(p.id)
                        ? { ...p, is_published: nextPublished }
                        : p,
                ),
            );
        }
        selectedIds.value = [];
        emit('notify', {
            tone: 'success',
            message: `Bulk action (${action}) completed.`,
        });
    }
};

const handleExcelImport = async (event: Event): Promise<void> => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) {
        return;
    }
    const formData = new FormData();
    formData.append('file', file);

    const response = await fetch('/api/v1/cms/pages/import', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
        body: formData,
    });
    const json = (await response.json().catch(() => ({}))) as {
        message?: string;
    };
    emit('notify', {
        tone: response.ok ? 'success' : 'error',
        message: json.message ?? 'Import processed.',
    });
    input.value = '';
};

const handleMediaUploaded = (item: CmsMediaRecord): void => {
    emit('update:media', [item, ...props.media]);
    editDraft.og_image = item.optimized_url || item.url;
};

const handleMediaDeleted = (id: number): void => {
    emit(
        'update:media',
        props.media.filter((m) => m.id !== id),
    );
};
</script>

<template>
    <div :class="styles.dialogForm">
        <div v-if="layoutConfig.show_tabs" :class="styles.tabBar">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                :class="[
                    styles.tabButton,
                    activeTab === tab.key
                        ? styles.tabButtonActive
                        : styles.tabButtonInactive,
                ]"
                @click="
                    activeTab = tab.key;
                    currentPage = 1;
                "
            >
                {{ tab.label }}
            </button>
        </div>

        <div v-if="activeTab === 'transfer'" :class="styles.panelCard">
            <div :class="styles.panelHeader">
                <div :class="styles.panelTitleWrap">
                    <h2 :class="styles.panelTitle">
                        {{ t('Excel Import & Export') }}
                    </h2>
                    <p :class="styles.panelDescription">
                        {{
                            t(
                                'Export live public pages via Maatwebsite Excel or bulk import spreadsheets.',
                            )
                        }}
                    </p>
                </div>
            </div>
            <div :class="styles.panelBody">
                <div :class="styles.footerActions">
                    <input
                        ref="excelImportInput"
                        type="file"
                        accept=".xlsx,.xls,.csv"
                        :class="styles.hiddenInput"
                        @change="handleExcelImport"
                    />
                    <Button
                        type="button"
                        variant="outline"
                        as="a"
                        href="/api/v1/cms/pages/export"
                    >
                        <Download :class="styles.iconXs" />
                        <span>{{ t('Download public-pages.xlsx') }}</span>
                    </Button>
                    <Button type="button" @click="excelImportInput?.click()">
                        <Upload :class="styles.iconXs" />
                        <span>{{ t('Import Excel / CSV') }}</span>
                    </Button>
                </div>
            </div>
        </div>

        <div :class="styles.panelCard">
            <div :class="styles.panelHeader">
                <div :class="styles.panelTitleWrap">
                    <h2 :class="styles.panelTitle">
                        {{ t('Public Pages Data Table') }}
                    </h2>
                    <p :class="styles.panelDescription">
                        {{
                            t(
                                'Live records from public_pages with SEO, per-page navigations, bulk operations, and gesture editor.',
                            )
                        }}
                    </p>
                </div>

                <Button type="button" size="sm" @click="openCreateDialog">
                    <Plus :class="styles.iconXs" />
                    <span>{{ t('New Page') }}</span>
                </Button>
            </div>

            <div :class="styles.toolbarRow">
                <div :class="styles.searchWrap">
                    <Search :class="styles.searchIcon" />
                    <Input
                        v-model="searchQuery"
                        type="search"
                        :placeholder="t('Search title, slug, meta...')"
                        :class="styles.searchInput"
                    />
                </div>

                <div :class="styles.footerActions">
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button type="button" variant="outline" size="sm">
                                <Columns3 :class="styles.iconXs" />
                                <span>{{ t('Columns') }}</span>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuLabel>
                                {{ t('Visible Columns') }}
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator />
                            <DropdownMenuCheckboxItem
                                v-for="col in allColumns"
                                :key="col.key"
                                :model-value="visibleCols[col.key]"
                                @update:model-value="
                                    (val) =>
                                        (visibleCols[col.key] = Boolean(val))
                                "
                            >
                                {{ col.label }}
                            </DropdownMenuCheckboxItem>
                        </DropdownMenuContent>
                    </DropdownMenu>

                    <Select v-model="perPage">
                        <SelectTrigger :class="styles.smallSelect">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="5">{{
                                t(':count rows', { count: 5 })
                            }}</SelectItem>
                            <SelectItem value="10">{{
                                t(':count rows', { count: 10 })
                            }}</SelectItem>
                            <SelectItem value="25">{{
                                t(':count rows', { count: 25 })
                            }}</SelectItem>
                            <SelectItem value="50">{{
                                t(':count rows', { count: 50 })
                            }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <div :class="styles.filterGrid">
                <Select v-model="filterStatus">
                    <SelectTrigger>
                        <SelectValue :placeholder="t('Publish status')" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{{
                            t('All Statuses')
                        }}</SelectItem>
                        <SelectItem value="published">{{
                            t('Published Only')
                        }}</SelectItem>
                        <SelectItem value="draft">{{
                            t('Drafts Only')
                        }}</SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="filterNavVisibility">
                    <SelectTrigger>
                        <SelectValue :placeholder="t('Nav visibility')" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{{
                            t('All Menu Visibility')
                        }}</SelectItem>
                        <SelectItem value="visible">{{
                            t('Shown in Nav')
                        }}</SelectItem>
                        <SelectItem value="hidden">{{
                            t('Hidden from Nav')
                        }}</SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="filterPresetId">
                    <SelectTrigger>
                        <SelectValue :placeholder="t('Navigation preset')" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{{
                            t('All Nav Presets')
                        }}</SelectItem>
                        <SelectItem value="none">{{
                            t('System Auto Menu')
                        }}</SelectItem>
                        <SelectItem
                            v-for="nav in navigations"
                            :key="nav.id"
                            :value="String(nav.id)"
                        >
                            {{ nav.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="filterTag">
                    <SelectTrigger>
                        <SelectValue :placeholder="t('Filter tag')" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{{ t('All Tags') }}</SelectItem>
                        <SelectItem
                            v-for="tag in availableTags"
                            :key="tag"
                            :value="tag"
                        >
                            {{ tag }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div v-if="selectedIds.length > 0" :class="styles.bulkBar">
                <span :class="styles.rowTitle">
                    {{
                        t(':count page(s) selected', {
                            count: selectedIds.length,
                        })
                    }}
                </span>
                <div :class="styles.bulkActions">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        @click="runBulkAction('publish')"
                    >
                        {{ t('Publish Selected') }}
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        @click="runBulkAction('unpublish')"
                    >
                        {{ t('Set Draft') }}
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="destructive"
                        @click="runBulkAction('delete')"
                    >
                        {{ t('Bulk Delete') }}
                    </Button>
                </div>
            </div>

            <div :class="styles.tableWrap">
                <table :class="styles.table">
                    <thead>
                        <tr :class="styles.tableHeadRow">
                            <th :class="styles.tableTh">
                                <Checkbox
                                    :model-value="allVisibleSelected"
                                    @update:model-value="toggleAllVisible"
                                />
                            </th>
                            <th
                                v-if="visibleCols.title"
                                :class="styles.tableTh"
                            >
                                {{ t('Page Title') }}
                            </th>
                            <th v-if="visibleCols.slug" :class="styles.tableTh">
                                {{ t('URL Slug') }}
                            </th>
                            <th
                                v-if="visibleCols.navigation"
                                :class="styles.tableTh"
                            >
                                {{ t('Navigation Preset') }}
                            </th>
                            <th v-if="visibleCols.seo" :class="styles.tableTh">
                                {{ t('SEO & Locales') }}
                            </th>
                            <th
                                v-if="visibleCols.status"
                                :class="styles.tableTh"
                            >
                                {{ t('Status') }}
                            </th>
                            <th
                                v-if="visibleCols.sections"
                                :class="styles.tableTh"
                            >
                                {{ t('Blocks') }}
                            </th>
                            <th
                                v-if="visibleCols.updated_at"
                                :class="styles.tableTh"
                            >
                                {{ t('Updated') }}
                            </th>
                            <th :class="styles.tableTh">{{ t('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="pageItem in paginatedPages"
                            :key="pageItem.id"
                            :class="styles.tableRow"
                            @click="focusedPageId = pageItem.id"
                        >
                            <td :class="styles.tableTd" @click.stop>
                                <Checkbox
                                    :model-value="
                                        selectedIds.includes(pageItem.id)
                                    "
                                    @update:model-value="
                                        (val) =>
                                            toggleRowSelection(pageItem.id, val)
                                    "
                                />
                            </td>
                            <td
                                v-if="visibleCols.title"
                                :class="styles.tableTd"
                            >
                                <div :class="styles.rowTitle">
                                    {{ pageItem.title }}
                                </div>
                                <div :class="styles.rowSub">
                                    {{
                                        pageItem.description ||
                                        t('No summary set')
                                    }}
                                </div>
                            </td>
                            <td v-if="visibleCols.slug" :class="styles.tableTd">
                                <Badge variant="outline">
                                    /{{ pageItem.slug }}
                                </Badge>
                            </td>
                            <td
                                v-if="visibleCols.navigation"
                                :class="styles.tableTd"
                            >
                                <span :class="styles.rowSub">
                                    {{
                                        pageItem.header_navigation_name ||
                                        t('Auto Menu')
                                    }}
                                </span>
                            </td>
                            <td v-if="visibleCols.seo" :class="styles.tableTd">
                                <div :class="styles.badgeGroup">
                                    <Badge variant="secondary">
                                        {{ pageItem.robots || 'index,follow' }}
                                    </Badge>
                                    <Badge
                                        v-for="tag in pageItem.tags ?? []"
                                        :key="tag"
                                        variant="outline"
                                    >
                                        {{ tag }}
                                    </Badge>
                                </div>
                            </td>
                            <td
                                v-if="visibleCols.status"
                                :class="styles.tableTd"
                            >
                                <Badge
                                    :variant="
                                        pageItem.is_published
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{
                                        pageItem.is_published
                                            ? t('Published')
                                            : t('Draft')
                                    }}
                                </Badge>
                            </td>
                            <td
                                v-if="visibleCols.sections"
                                :class="styles.tableTd"
                            >
                                <Badge variant="outline">
                                    {{
                                        t(':count blocks', {
                                            count:
                                                pageItem.sections?.length ?? 0,
                                        })
                                    }}
                                </Badge>
                            </td>
                            <td
                                v-if="visibleCols.updated_at"
                                :class="styles.tableTd"
                            >
                                <span :class="styles.rowSub">
                                    {{
                                        pageItem.updated_at
                                            ? pageItem.updated_at.slice(0, 10)
                                            : t('Synced')
                                    }}
                                </span>
                            </td>
                            <td :class="styles.tableTd" @click.stop>
                                <div :class="styles.rowActions">
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        as="a"
                                        :href="
                                            pageItem.slug === 'home'
                                                ? '/'
                                                : `/${pageItem.slug}`
                                        "
                                        target="_blank"
                                    >
                                        <ExternalLink :class="styles.iconXs" />
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        @click="openEditDialog(pageItem)"
                                    >
                                        <Pencil :class="styles.iconXs" />
                                        <span>{{ t('Edit') }}</span>
                                    </Button>
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="destructive"
                                        @click="deletePage(pageItem)"
                                    >
                                        <Trash2 :class="styles.iconXs" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div :class="styles.paginationBar">
                <span :class="styles.rowSub">
                    {{
                        t('Showing :count of :total pages', {
                            count: paginatedPages.length,
                            total: filteredPages.length,
                        })
                    }}
                </span>
                <div :class="styles.footerActions">
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        :disabled="currentPage <= 1"
                        @click="currentPage -= 1"
                    >
                        <ChevronLeft :class="styles.iconXs" />
                        <span>{{ t('Prev') }}</span>
                    </Button>
                    <span :class="styles.pageTitle">
                        {{
                            t('Page :current / :total', {
                                current: currentPage,
                                total: totalPages,
                            })
                        }}
                    </span>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        :disabled="currentPage >= totalPages"
                        @click="currentPage += 1"
                    >
                        <span>{{ t('Next') }}</span>
                        <ChevronRight :class="styles.iconXs" />
                    </Button>
                </div>
            </div>
        </div>

        <div :class="styles.footerBar">
            <div :class="styles.panelTitleWrap">
                <p :class="styles.rowTitle">
                    {{ t('Selected Page Actions') }}
                    <span v-if="activeTargetPage">
                        — {{ activeTargetPage.title }} (/{{
                            activeTargetPage.slug
                        }})
                    </span>
                </p>
                <p :class="styles.rowSub">
                    {{
                        t(
                            'Open the gesture-driven editor sheet or remove the selected public page.',
                        )
                    }}
                </p>
            </div>

            <div :class="styles.footerActions">
                <Button
                    type="button"
                    variant="outline"
                    :disabled="!activeTargetPage"
                    @click="openEditDialog(activeTargetPage)"
                >
                    <Pencil :class="styles.iconXs" />
                    <span>{{ t('Edit Page') }}</span>
                </Button>
                <Button
                    type="button"
                    variant="destructive"
                    :disabled="!activeTargetPage"
                    @click="deletePage(activeTargetPage)"
                >
                    <Trash2 :class="styles.iconXs" />
                    <span>{{ t('Delete Page') }}</span>
                </Button>
            </div>
        </div>

        <GestureMotionDialog
            v-model:open="isDialogOpen"
            :title="
                editDraft.id
                    ? t('Edit Page: :title', { title: editDraft.title })
                    : t('Create Public Page')
            "
            :description="
                t(
                    'Gesture-driven editor sheet — drag handle down to dismiss, or update routing, navigation presets, SEO, translations, and media.',
                )
            "
            width="xl"
        >
            <div :class="styles.dialogForm">
                <div :class="styles.tabBar">
                    <button
                        type="button"
                        :class="[
                            styles.tabButton,
                            dialogSection === 'general'
                                ? styles.tabButtonActive
                                : styles.tabButtonInactive,
                        ]"
                        @click="dialogSection = 'general'"
                    >
                        {{ t('General & Navigation') }}
                    </button>
                    <button
                        type="button"
                        :class="[
                            styles.tabButton,
                            dialogSection === 'seo'
                                ? styles.tabButtonActive
                                : styles.tabButtonInactive,
                        ]"
                        @click="dialogSection = 'seo'"
                    >
                        {{ t('SEO & OpenGraph') }}
                    </button>
                    <button
                        v-if="editDraft.id"
                        type="button"
                        :class="[
                            styles.tabButton,
                            dialogSection === 'translations'
                                ? styles.tabButtonActive
                                : styles.tabButtonInactive,
                        ]"
                        @click="dialogSection = 'translations'"
                    >
                        {{ t('Translations') }}
                    </button>
                    <button
                        v-if="editDraft.id"
                        type="button"
                        :class="[
                            styles.tabButton,
                            dialogSection === 'media'
                                ? styles.tabButtonActive
                                : styles.tabButtonInactive,
                        ]"
                        @click="dialogSection = 'media'"
                    >
                        {{ t('Media Upload') }}
                    </button>
                </div>

                <div
                    v-if="dialogSection === 'general'"
                    :class="styles.formGrid"
                >
                    <div :class="styles.formField">
                        <Label>{{ t('Page Title') }}</Label>
                        <Input v-model="editDraft.title" />
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('URL Slug') }}</Label>
                        <Input v-model="editDraft.slug" />
                    </div>
                    <div :class="styles.formFieldFull">
                        <Label>{{ t('Description') }}</Label>
                        <textarea
                            v-model="editDraft.description"
                            rows="2"
                            :class="styles.textarea"
                        />
                    </div>
                    <div :class="styles.formField">
                        <Label>{{
                            t('Custom Header Navigation Preset')
                        }}</Label>
                        <Select v-model="editDraft.header_navigation_id">
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">
                                    {{ t('System Default Menu') }}
                                </SelectItem>
                                <SelectItem
                                    v-for="nav in navigations"
                                    :key="nav.id"
                                    :value="String(nav.id)"
                                >
                                    {{ nav.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('Custom Footer Preset') }}</Label>
                        <Select v-model="editDraft.footer_navigation_id">
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">
                                    {{ t('Inherit Header / Default') }}
                                </SelectItem>
                                <SelectItem
                                    v-for="nav in navigations"
                                    :key="nav.id"
                                    :value="String(nav.id)"
                                >
                                    {{ nav.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('Tags (comma separated)') }}</Label>
                        <Input
                            v-model="editDraft.tagsInput"
                            placeholder="promo, campaign, launch"
                        />
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('Sort Order') }}</Label>
                        <Input
                            v-model.number="editDraft.sort_order"
                            type="number"
                        />
                    </div>
                    <div :class="styles.switchRow">
                        <div>
                            <p :class="styles.rowTitle">{{ t('Published') }}</p>
                            <p :class="styles.rowSub">
                                {{
                                    t(
                                        'Allow public visitors to access this page.',
                                    )
                                }}
                            </p>
                        </div>
                        <Checkbox
                            :model-value="editDraft.is_published"
                            @update:model-value="
                                (val) => (editDraft.is_published = Boolean(val))
                            "
                        />
                    </div>
                    <div :class="styles.switchRow">
                        <div>
                            <p :class="styles.rowTitle">
                                {{ t('Show in Nav Menu') }}
                            </p>
                            <p :class="styles.rowSub">
                                {{
                                    t('Include in automatic navigation menus.')
                                }}
                            </p>
                        </div>
                        <Checkbox
                            :model-value="editDraft.is_nav_visible"
                            @update:model-value="
                                (val) =>
                                    (editDraft.is_nav_visible = Boolean(val))
                            "
                        />
                    </div>
                </div>

                <div v-if="dialogSection === 'seo'" :class="styles.formGrid">
                    <div :class="styles.formField">
                        <Label>{{ t('Meta Title') }}</Label>
                        <Input v-model="editDraft.meta_title" />
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('Robots Directive') }}</Label>
                        <Input v-model="editDraft.robots" />
                    </div>
                    <div :class="styles.formFieldFull">
                        <Label>{{ t('Meta Description') }}</Label>
                        <textarea
                            v-model="editDraft.meta_description"
                            rows="2"
                            :class="styles.textarea"
                        />
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('Meta Keywords') }}</Label>
                        <Input v-model="editDraft.meta_keywords" />
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('Canonical URL') }}</Label>
                        <Input v-model="editDraft.canonical_url" />
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('OpenGraph Title') }}</Label>
                        <Input v-model="editDraft.og_title" />
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('OpenGraph Image URL') }}</Label>
                        <Input v-model="editDraft.og_image" />
                    </div>
                </div>

                <div
                    v-if="dialogSection === 'translations' && editDraft.id"
                    :class="styles.formGrid"
                >
                    <div :class="styles.formFieldFull">
                        <Label>{{ t('Target Locale') }}</Label>
                        <Select
                            :model-value="translationLocale"
                            @update:model-value="
                                (val) => {
                                    const current = pages.find(
                                        (p) => p.id === editDraft.id,
                                    );
                                    if (current && typeof val === 'string') {
                                        loadLocaleTranslations(current, val);
                                    }
                                }
                            "
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="locale in locales"
                                    :key="locale"
                                    :value="locale"
                                >
                                    {{ locale.toUpperCase() }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('Translated Title') }}</Label>
                        <Input v-model="editDraft.localizedTitle" />
                    </div>
                    <div :class="styles.formField">
                        <Label>{{ t('Translated Meta Title') }}</Label>
                        <Input v-model="editDraft.localizedMetaTitle" />
                    </div>
                    <div :class="styles.formFieldFull">
                        <Label>{{ t('Translated Description') }}</Label>
                        <textarea
                            v-model="editDraft.localizedDescription"
                            rows="2"
                            :class="styles.textarea"
                        />
                    </div>
                    <div :class="styles.formFieldFull">
                        <Button
                            type="button"
                            variant="secondary"
                            :disabled="isSaving"
                            @click="saveTranslation"
                        >
                            {{
                                t('Save :locale Translation', {
                                    locale: translationLocale.toUpperCase(),
                                })
                            }}
                        </Button>
                    </div>
                </div>

                <MediaUploader
                    v-if="dialogSection === 'media' && editDraft.id"
                    :media="media"
                    :pages="pages"
                    :default-page-id="editDraft.id"
                    @uploaded="handleMediaUploaded"
                    @deleted="handleMediaDeleted"
                />
            </div>

            <template #footer>
                <Button
                    type="button"
                    variant="outline"
                    @click="isDialogOpen = false"
                >
                    {{ t('Close') }}
                </Button>
                <Button type="button" :disabled="isSaving" @click="savePage">
                    <Save :class="styles.iconXs" />
                    <span>{{
                        isSaving ? t('Saving...') : t('Save Page')
                    }}</span>
                </Button>
            </template>
        </GestureMotionDialog>
    </div>
</template>
