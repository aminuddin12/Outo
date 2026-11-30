<script setup lang="ts">
import {
    ArrowDown,
    ArrowUp,
    CopyPlus,
    Download,
    GripVertical,
    Pencil,
    Plus,
    Save,
    Trash2,
    Upload,
} from '@lucide/vue';
import { motion } from 'motion-v';
import { computed, reactive, ref } from 'vue';
import { RichTextEditor } from '@/components/main/editor';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import builderConfig from '@/configs/cms/builder.json';
import workspaceConfig from '@/configs/cms/workspace.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { CmsMediaRecord, CmsPageRecord, CmsSectionRecord } from '@/types';
import GestureMotionDialog from '../layouts/GestureMotionDialog.vue';
import MediaUploader from './MediaUploader.vue';

type Props = {
    sections: CmsSectionRecord[];
    pages: CmsPageRecord[];
    media: CmsMediaRecord[];
    locales?: string[];
};

const props = withDefaults(defineProps<Props>(), {
    locales: () => ['en', 'id'],
});

const emit = defineEmits<{
    'update:sections': [sections: CmsSectionRecord[]];
    'update:media': [media: CmsMediaRecord[]];
    notify: [payload: { tone: 'success' | 'error'; message: string }];
}>();

const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(builderConfig));
const wStyles = computed(() => resolveSlotClasses(workspaceConfig));

const filterPageId = ref<string>('all');
const filterType = ref<string>('all');
const searchTerm = ref('');
const draggedId = ref<number | null>(null);
const selectedSection = ref<CmsSectionRecord | null>(null);
const isEditorOpen = ref(false);
const isMediaPickerOpen = ref(false);
const isSaving = ref(false);
const excelInputRef = ref<HTMLInputElement | null>(null);
const jsonInputRef = ref<HTMLInputElement | null>(null);

const sectionTypes = [
    'hero',
    'features',
    'showcase',
    'articles',
    'faq',
    'cta',
    'ad_slot',
] as const;

type DraftSectionState = {
    id: number | null;
    public_page_id: string;
    section_key: string;
    type: CmsSectionRecord['type'];
    sort_order: number;
    is_active: boolean;
    badge: string;
    heading: string;
    subheading: string;
    bodyHtml: string;
    primaryLabel: string;
    primaryHref: string;
    secondaryLabel: string;
    secondaryHref: string;
    mediaSrc: string;
    mediaAlt: string;
    mediaTitle: string;
    mediaCaption: string;
    placement: string;
    itemsJson: string;
    rawPayloadJson: string;
};

const draft = reactive<DraftSectionState>({
    id: null,
    public_page_id: String(props.pages[0]?.id ?? ''),
    section_key: '',
    type: 'hero',
    sort_order: 1,
    is_active: true,
    badge: '',
    heading: '',
    subheading: '',
    bodyHtml: '',
    primaryLabel: '',
    primaryHref: '/',
    secondaryLabel: '',
    secondaryHref: '/contact',
    mediaSrc: '',
    mediaAlt: '',
    mediaTitle: '',
    mediaCaption: '',
    placement: 'between_sections',
    itemsJson: '[]',
    rawPayloadJson: '{}',
});

const filteredSections = computed(() => {
    const query = searchTerm.value.trim().toLowerCase();

    return [...props.sections]
        .sort((a, b) => a.sort_order - b.sort_order || a.id - b.id)
        .filter((section) => {
            if (
                filterPageId.value !== 'all' &&
                String(section.public_page_id) !== filterPageId.value
            ) {
                return false;
            }
            if (
                filterType.value !== 'all' &&
                section.type !== filterType.value
            ) {
                return false;
            }
            if (query !== '') {
                const heading = String(
                    section.payload?.heading ?? '',
                ).toLowerCase();

                return (
                    section.section_key.toLowerCase().includes(query) ||
                    heading.includes(query) ||
                    (section.page_title ?? '').toLowerCase().includes(query)
                );
            }

            return true;
        });
});

const openCreateSection = (): void => {
    selectedSection.value = null;
    Object.assign(draft, {
        id: null,
        public_page_id:
            filterPageId.value !== 'all'
                ? filterPageId.value
                : String(props.pages[0]?.id ?? ''),
        section_key: `block-${Date.now().toString().slice(-4)}`,
        type: 'features',
        sort_order: props.sections.length + 1,
        is_active: true,
        badge: 'Modular Block',
        heading: 'New Content Section',
        subheading: 'Compose headings, media, rich text, and structured items.',
        bodyHtml: '',
        primaryLabel: 'Explore',
        primaryHref: '/services',
        secondaryLabel: '',
        secondaryHref: '',
        mediaSrc: '',
        mediaAlt: 'Section illustration',
        mediaTitle: 'Media Asset',
        mediaCaption: '',
        placement: 'between_sections',
        itemsJson: JSON.stringify(
            [
                {
                    title: 'First Highlight',
                    badge: 'Core',
                    description: 'Describe key benefit or card value here.',
                },
            ],
            null,
            2,
        ),
        rawPayloadJson: '{}',
    });
    isEditorOpen.value = true;
};

const openEditSection = (section: CmsSectionRecord): void => {
    selectedSection.value = section;
    const p = (section.payload ?? {}) as Record<string, unknown>;
    const primary = (p.primaryAction ?? p.action ?? {}) as Record<
        string,
        unknown
    >;
    const secondary = (p.secondaryAction ?? {}) as Record<string, unknown>;
    const mediaObj = (p.media ?? {}) as Record<string, unknown>;
    const listItems = p.items ?? p.highlights ?? [];

    Object.assign(draft, {
        id: section.id,
        public_page_id: String(section.public_page_id),
        section_key: section.section_key,
        type: section.type,
        sort_order: section.sort_order,
        is_active: section.is_active,
        badge: String(p.badge ?? ''),
        heading: String(p.heading ?? ''),
        subheading: String(p.subheading ?? ''),
        bodyHtml: String(p.bodyHtml ?? ''),
        primaryLabel: String(primary.label ?? ''),
        primaryHref: String(primary.href ?? ''),
        secondaryLabel: String(secondary.label ?? ''),
        secondaryHref: String(secondary.href ?? ''),
        mediaSrc: String(mediaObj.src ?? ''),
        mediaAlt: String(mediaObj.alt ?? ''),
        mediaTitle: String(mediaObj.title ?? ''),
        mediaCaption: String(mediaObj.caption ?? ''),
        placement: String(p.placement ?? 'between_sections'),
        itemsJson: JSON.stringify(listItems, null, 2),
        rawPayloadJson: JSON.stringify(p, null, 2),
    });
    isEditorOpen.value = true;
};

const buildPayloadFromDraft = (): Record<string, unknown> => {
    let base: Record<string, unknown> = {};
    try {
        base = JSON.parse(draft.rawPayloadJson || '{}') as Record<
            string,
            unknown
        >;
    } catch {
        base = {};
    }

    let parsedItems: unknown[] = [];
    try {
        const parsed = JSON.parse(draft.itemsJson || '[]');
        if (Array.isArray(parsed)) {
            parsedItems = parsed;
        }
    } catch {
        parsedItems = [];
    }

    const nextPayload: Record<string, unknown> = {
        ...base,
        badge: draft.badge,
        heading: draft.heading,
        subheading: draft.subheading,
    };

    if (draft.bodyHtml) {
        nextPayload.bodyHtml = draft.bodyHtml;
    }

    if (draft.type === 'hero' || draft.type === 'cta') {
        nextPayload.primaryAction = {
            label: draft.primaryLabel || 'Get Started',
            href: draft.primaryHref || '/',
        };
        if (draft.secondaryLabel) {
            nextPayload.secondaryAction = {
                label: draft.secondaryLabel,
                href: draft.secondaryHref || '/contact',
            };
        }
    }

    if (draft.type === 'showcase') {
        nextPayload.action = {
            label: draft.primaryLabel || 'Learn More',
            href: draft.primaryHref || '/',
        };
        nextPayload.highlights = parsedItems;
    }

    if (draft.type === 'hero' || draft.type === 'showcase') {
        nextPayload.media = {
            title: draft.mediaTitle || draft.heading || 'Preview',
            caption: draft.mediaCaption || '',
            badge: draft.badge || 'Featured',
            ratio: 'video',
            src: draft.mediaSrc || null,
            alt: draft.mediaAlt || draft.heading || 'Media preview',
        };
    }

    if (
        draft.type === 'features' ||
        draft.type === 'articles' ||
        draft.type === 'faq'
    ) {
        nextPayload.items = parsedItems;
    }

    if (draft.type === 'ad_slot') {
        nextPayload.placement = draft.placement || 'between_sections';
    }

    return nextPayload;
};

const saveSection = async (): Promise<void> => {
    isSaving.value = true;
    const payload = buildPayloadFromDraft();
    const isUpdate = draft.id !== null;
    const url = isUpdate
        ? `/api/v1/cms/sections/${draft.id}`
        : '/api/v1/cms/sections';
    const method = isUpdate ? 'PATCH' : 'POST';

    try {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({
                public_page_id: Number(draft.public_page_id),
                section_key: draft.section_key,
                type: draft.type,
                sort_order: draft.sort_order,
                is_active: draft.is_active,
                payload,
            }),
        });

        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsSectionRecord;
            message?: string;
        };

        if (!response.ok || !json.data) {
            emit('notify', {
                tone: 'error',
                message: json.message ?? 'Failed to save section.',
            });

            return;
        }

        const updatedList = isUpdate
            ? props.sections.map((s) =>
                  s.id === json.data?.id ? json.data : s,
              )
            : [...props.sections, json.data];

        emit('update:sections', updatedList);
        emit('notify', {
            tone: 'success',
            message: isUpdate
                ? 'Section updated in database.'
                : 'Section created in database.',
        });
        isEditorOpen.value = false;
    } catch {
        emit('notify', {
            tone: 'error',
            message: 'Network error saving section.',
        });
    } finally {
        isSaving.value = false;
    }
};

const toggleSectionActive = async (
    section: CmsSectionRecord,
): Promise<void> => {
    try {
        const response = await fetch(`/api/v1/cms/sections/${section.id}`, {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({ is_active: !section.is_active }),
        });

        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsSectionRecord;
        };

        if (response.ok && json.data) {
            emit(
                'update:sections',
                props.sections.map((s) =>
                    s.id === json.data?.id ? json.data : s,
                ),
            );
        }
    } catch {
        emit('notify', {
            tone: 'error',
            message: 'Unable to toggle section status.',
        });
    }
};

const duplicateSection = async (section: CmsSectionRecord): Promise<void> => {
    try {
        const response = await fetch('/api/v1/cms/sections', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({
                public_page_id: section.public_page_id,
                section_key: `${section.section_key}-copy-${Date.now().toString().slice(-3)}`,
                type: section.type,
                payload: section.payload,
                translations: section.translations ?? {},
                sort_order: section.sort_order + 1,
                is_active: section.is_active,
            }),
        });

        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsSectionRecord;
            message?: string;
        };

        if (response.ok && json.data) {
            emit('update:sections', [...props.sections, json.data]);
            emit('notify', {
                tone: 'success',
                message: t('Section duplicated.'),
            });
        } else {
            emit('notify', {
                tone: 'error',
                message: json.message ?? t('Unable to duplicate section.'),
            });
        }
    } catch {
        emit('notify', {
            tone: 'error',
            message: t('Network error duplicating section.'),
        });
    }
};

const deleteSection = async (section: CmsSectionRecord): Promise<void> => {
    try {
        const response = await fetch(`/api/v1/cms/sections/${section.id}`, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });

        if (response.ok) {
            emit(
                'update:sections',
                props.sections.filter((s) => s.id !== section.id),
            );
            emit('notify', {
                tone: 'success',
                message: t('Section deleted.'),
            });
        }
    } catch {
        emit('notify', {
            tone: 'error',
            message: t('Unable to delete section.'),
        });
    }
};

const persistOrder = async (ordered: CmsSectionRecord[]): Promise<void> => {
    const normalized = ordered.map((item, idx) => ({
        ...item,
        sort_order: idx + 1,
    }));
    emit('update:sections', normalized);

    await fetch('/api/v1/cms/sections/reorder', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
        },
        body: JSON.stringify({
            items: normalized.map((item) => ({
                id: item.id,
                sort_order: item.sort_order,
            })),
        }),
    });
};

const handleDragStart = (id: number): void => {
    draggedId.value = id;
};

const handleDropOnCard = (targetId: number): void => {
    if (draggedId.value === null || draggedId.value === targetId) {
        draggedId.value = null;

        return;
    }

    const list = [...props.sections].sort(
        (a, b) => a.sort_order - b.sort_order || a.id - b.id,
    );
    const fromIndex = list.findIndex((s) => s.id === draggedId.value);
    const toIndex = list.findIndex((s) => s.id === targetId);

    if (fromIndex === -1 || toIndex === -1) {
        draggedId.value = null;

        return;
    }

    const [moved] = list.splice(fromIndex, 1);
    list.splice(toIndex, 0, moved);
    draggedId.value = null;
    void persistOrder(list);
};

const moveCard = (index: number, delta: number): void => {
    const list = [...props.sections].sort(
        (a, b) => a.sort_order - b.sort_order || a.id - b.id,
    );
    const targetIndex = index + delta;
    if (targetIndex < 0 || targetIndex >= list.length) {
        return;
    }
    const [moved] = list.splice(index, 1);
    list.splice(targetIndex, 0, moved);
    void persistOrder(list);
};

const exportSectionsJson = (): void => {
    const blob = new Blob([JSON.stringify(filteredSections.value, null, 2)], {
        type: 'application/json',
    });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');
    anchor.href = url;
    anchor.download = 'cms-sections.json';
    anchor.click();
    URL.revokeObjectURL(url);
};

const handleImportJson = async (event: Event): Promise<void> => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) {
        return;
    }

    try {
        const text = await file.text();
        const items = JSON.parse(text) as Partial<CmsSectionRecord>[];
        if (!Array.isArray(items)) {
            emit('notify', {
                tone: 'error',
                message: 'Invalid JSON file format.',
            });

            return;
        }

        const created: CmsSectionRecord[] = [];
        for (const item of items) {
            const response = await fetch('/api/v1/cms/sections', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    public_page_id:
                        item.public_page_id ?? Number(props.pages[0]?.id ?? 1),
                    section_key:
                        item.section_key ??
                        `imported-${Date.now().toString().slice(-4)}`,
                    type: item.type ?? 'features',
                    payload: item.payload ?? { heading: 'Imported Block' },
                    is_active: item.is_active ?? true,
                }),
            });
            const json = (await response.json().catch(() => ({}))) as {
                data?: CmsSectionRecord;
            };
            if (response.ok && json.data) {
                created.push(json.data);
            }
        }

        if (created.length > 0) {
            emit('update:sections', [...props.sections, ...created]);
            emit('notify', {
                tone: 'success',
                message: `Imported ${created.length} sections from JSON.`,
            });
        }
    } catch {
        emit('notify', {
            tone: 'error',
            message: 'Unable to parse sections JSON file.',
        });
    } finally {
        if (jsonInputRef.value) {
            jsonInputRef.value.value = '';
        }
    }
};

const handleImportExcel = async (event: Event): Promise<void> => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    if (!file) {
        return;
    }

    const formData = new FormData();
    formData.append('file', file);

    try {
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
            message: json.message ?? 'Excel import finished.',
        });
    } finally {
        if (excelInputRef.value) {
            excelInputRef.value.value = '';
        }
    }
};

const handleMediaUploaded = (item: CmsMediaRecord): void => {
    emit('update:media', [item, ...props.media]);
    draft.mediaSrc = item.optimized_url || item.url;
    draft.mediaTitle = item.name;
};

const handleMediaDeleted = (id: number): void => {
    emit(
        'update:media',
        props.media.filter((m) => m.id !== id),
    );
};

const handleMediaPicked = (item: CmsMediaRecord): void => {
    draft.mediaSrc = item.optimized_url || item.url;
    draft.mediaTitle = item.name;
    isMediaPickerOpen.value = false;
};
</script>

<template>
    <div :class="styles.stackCol">
        <div :class="styles.toolbar">
            <div :class="styles.toolbarGroup">
                <Input
                    v-model="searchTerm"
                    type="search"
                    :placeholder="t('Search section key, heading, page...')"
                />

                <Select v-model="filterPageId">
                    <SelectTrigger :class="wStyles.mediumSelect">
                        <SelectValue :placeholder="t('Filter by page')" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{{
                            t('All Pages')
                        }}</SelectItem>
                        <SelectItem
                            v-for="pageItem in pages"
                            :key="pageItem.id"
                            :value="String(pageItem.id)"
                        >
                            {{ pageItem.title }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="filterType">
                    <SelectTrigger :class="wStyles.mediumSelect">
                        <SelectValue :placeholder="t('All section types')" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{{
                            t('All Block Types')
                        }}</SelectItem>
                        <SelectItem
                            v-for="typeOption in sectionTypes"
                            :key="typeOption"
                            :value="typeOption"
                        >
                            {{ typeOption }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div :class="styles.toolbarGroup">
                <input
                    ref="jsonInputRef"
                    type="file"
                    accept="application/json"
                    :class="styles.hiddenInput"
                    @change="handleImportJson"
                />
                <input
                    ref="excelInputRef"
                    type="file"
                    accept=".xlsx,.xls,.csv"
                    :class="styles.hiddenInput"
                    @change="handleImportExcel"
                />

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    as="a"
                    href="/api/v1/cms/pages/export"
                >
                    <Download :class="styles.iconXs" />
                    <span>{{ t('Export XLSX') }}</span>
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="excelInputRef?.click()"
                >
                    <Upload :class="styles.iconXs" />
                    <span>{{ t('Import XLSX') }}</span>
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="exportSectionsJson"
                >
                    <Download :class="styles.iconXs" />
                    <span>{{ t('Export JSON') }}</span>
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="jsonInputRef?.click()"
                >
                    <Upload :class="styles.iconXs" />
                    <span>{{ t('Import JSON') }}</span>
                </Button>
                <Button type="button" size="sm" @click="openCreateSection">
                    <Plus :class="styles.iconXs" />
                    <span>{{ t('New Section') }}</span>
                </Button>
            </div>
        </div>

        <div v-if="filteredSections.length === 0" :class="wStyles.emptyBox">
            <p :class="styles.cardTitle">
                {{ t('No sections match current filter') }}
            </p>
            <p :class="styles.cardMeta">
                {{
                    t(
                        'Create a reusable section block or clear your active filters.',
                    )
                }}
            </p>
        </div>

        <div v-else :class="styles.cardsGrid">
            <motion.div
                v-for="(section, idx) in filteredSections"
                :key="section.id"
                layout
                draggable="true"
                :class="[
                    styles.sectionCard,
                    draggedId === section.id ? styles.sectionCardDragging : '',
                ]"
                @dragstart="handleDragStart(section.id)"
                @dragover.prevent
                @drop.prevent="handleDropOnCard(section.id)"
            >
                <div :class="styles.cardHeader">
                    <div :class="styles.cardTitleWrap">
                        <span :class="styles.dragHandle">
                            <GripVertical :class="styles.iconSm" />
                        </span>
                        <div>
                            <p :class="styles.cardTitle">
                                {{
                                    String(
                                        section.payload?.heading ??
                                            section.section_key,
                                    )
                                }}
                            </p>
                            <p :class="styles.cardMeta">
                                {{ t('Key') }}: {{ section.section_key }} ·
                                {{ t('Page') }}:
                                {{ section.page_title ?? t('Unassigned') }}
                            </p>
                        </div>
                    </div>

                    <div :class="wStyles.badgeGroup">
                        <Badge variant="secondary">{{ section.type }}</Badge>
                        <Badge
                            :variant="section.is_active ? 'default' : 'outline'"
                        >
                            {{
                                section.is_active ? t('Active') : t('Inactive')
                            }}
                        </Badge>
                    </div>
                </div>

                <div :class="styles.cardPreview">
                    {{
                        String(
                            section.payload?.subheading ??
                                t(
                                    'Drag card to reorder across page stack or open the section editor.',
                                ),
                        )
                    }}
                </div>

                <div :class="styles.cardFooter">
                    <div :class="styles.rowFlex">
                        <Checkbox
                            :model-value="section.is_active"
                            @update:model-value="toggleSectionActive(section)"
                        />
                        <span :class="styles.cardMeta">
                            {{
                                t('Order #:order', {
                                    order: section.sort_order,
                                })
                            }}
                        </span>
                    </div>

                    <div :class="styles.cardActions">
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            @click="moveCard(idx, -1)"
                        >
                            <ArrowUp :class="styles.iconXs" />
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            @click="moveCard(idx, 1)"
                        >
                            <ArrowDown :class="styles.iconXs" />
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            @click="duplicateSection(section)"
                        >
                            <CopyPlus :class="styles.iconXs" />
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="openEditSection(section)"
                        >
                            <Pencil :class="styles.iconXs" />
                            <span>{{ t('Edit') }}</span>
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="destructive"
                            @click="deleteSection(section)"
                        >
                            <Trash2 :class="styles.iconXs" />
                        </Button>
                    </div>
                </div>
            </motion.div>
        </div>

        <div :class="styles.editorPanel">
            <div :class="styles.editorHeader">
                <div>
                    <h3 :class="styles.editorTitle">
                        {{ t('Optimized Media Upload & Asset Manager') }}
                    </h3>
                    <p :class="styles.cardMeta">
                        {{
                            t(
                                'Upload and convert images to WebP thumbnails ready for any CMS section or page.',
                            )
                        }}
                    </p>
                </div>
                <Badge variant="outline">
                    {{ t(':count assets', { count: media.length }) }}
                </Badge>
            </div>
            <MediaUploader
                :media="media"
                :pages="pages"
                @uploaded="handleMediaUploaded"
                @deleted="handleMediaDeleted"
            />
        </div>

        <GestureMotionDialog
            v-model:open="isEditorOpen"
            :title="
                draft.id
                    ? t('Edit Section: :key', { key: draft.section_key })
                    : t('New Section')
            "
            :description="
                t(
                    'Customize block layout, rich HTML text with Quill 2.0.3, structured items, and optimized media.',
                )
            "
            width="xl"
        >
            <div :class="wStyles.dialogForm">
                <div :class="wStyles.formGrid">
                    <div :class="wStyles.formField">
                        <Label>{{ t('Assign Page') }}</Label>
                        <Select v-model="draft.public_page_id">
                            <SelectTrigger>
                                <SelectValue :placeholder="t('Choose page')" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="pageItem in pages"
                                    :key="pageItem.id"
                                    :value="String(pageItem.id)"
                                >
                                    {{ pageItem.title }} (/{{ pageItem.slug }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="wStyles.formField">
                        <Label>{{ t('Section Type') }}</Label>
                        <Select v-model="draft.type">
                            <SelectTrigger>
                                <SelectValue
                                    :placeholder="t('Select block type')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="typeItem in sectionTypes"
                                    :key="typeItem"
                                    :value="typeItem"
                                >
                                    {{ typeItem }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="wStyles.formField">
                        <Label>{{ t('Section Key') }}</Label>
                        <Input v-model="draft.section_key" />
                    </div>

                    <div :class="wStyles.formField">
                        <Label>{{ t('Badge Label') }}</Label>
                        <Input v-model="draft.badge" />
                    </div>

                    <div :class="wStyles.formFieldFull">
                        <Label>{{ t('Heading') }}</Label>
                        <Input v-model="draft.heading" />
                    </div>

                    <div :class="wStyles.formFieldFull">
                        <Label>{{ t('Subheading') }}</Label>
                        <textarea
                            v-model="draft.subheading"
                            rows="2"
                            :class="wStyles.textarea"
                        />
                    </div>

                    <div :class="wStyles.formFieldFull">
                        <Label>{{
                            t('Rich Editorial Content (Quill 2.0.3)')
                        }}</Label>
                        <RichTextEditor
                            v-model="draft.bodyHtml"
                            :placeholder="
                                t('Write formatted section content...')
                            "
                        />
                    </div>

                    <div :class="wStyles.formField">
                        <Label>{{ t('Primary CTA Label') }}</Label>
                        <Input v-model="draft.primaryLabel" />
                    </div>

                    <div :class="wStyles.formField">
                        <Label>{{ t('Primary CTA Href') }}</Label>
                        <Input v-model="draft.primaryHref" />
                    </div>

                    <div :class="wStyles.formFieldFull">
                        <Label>{{
                            t('Media Image URL (WebP Optimized)')
                        }}</Label>
                        <div :class="styles.rowFlex">
                            <Input v-model="draft.mediaSrc" />
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="isMediaPickerOpen = !isMediaPickerOpen"
                            >
                                {{
                                    isMediaPickerOpen
                                        ? t('Hide Media Picker')
                                        : t('Pick / Upload Image')
                                }}
                            </Button>
                        </div>
                    </div>

                    <div
                        v-if="isMediaPickerOpen"
                        :class="wStyles.formFieldFull"
                    >
                        <MediaUploader
                            :media="media"
                            :pages="pages"
                            selectable
                            @uploaded="handleMediaUploaded"
                            @deleted="handleMediaDeleted"
                            @select="handleMediaPicked"
                        />
                    </div>

                    <div :class="wStyles.formFieldFull">
                        <Label>{{
                            t('Structured Items / Highlights (JSON)')
                        }}</Label>
                        <textarea
                            v-model="draft.itemsJson"
                            rows="6"
                            :class="wStyles.textarea"
                        />
                    </div>

                    <div :class="wStyles.switchRow">
                        <div>
                            <p :class="styles.cardTitle">
                                {{ t('Active Section') }}
                            </p>
                            <p :class="styles.cardMeta">
                                {{ t('Render publicly when page loads.') }}
                            </p>
                        </div>
                        <Checkbox
                            :model-value="draft.is_active"
                            @update:model-value="
                                (val) => (draft.is_active = Boolean(val))
                            "
                        />
                    </div>
                </div>
            </div>

            <template #footer>
                <Button
                    type="button"
                    variant="outline"
                    @click="isEditorOpen = false"
                >
                    {{ t('Cancel') }}
                </Button>
                <Button type="button" :disabled="isSaving" @click="saveSection">
                    <Save :class="styles.iconXs" />
                    <span>{{
                        isSaving ? t('Saving Section...') : t('Save Section')
                    }}</span>
                </Button>
            </template>
        </GestureMotionDialog>
    </div>
</template>
