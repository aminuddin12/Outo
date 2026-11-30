<script setup lang="ts">
import {
    ArrowDown,
    ArrowUp,
    ChevronDown,
    ChevronRight,
    Eye,
    Film,
    Globe,
    GripVertical,
    Image as ImageIcon,
    LayoutGrid,
    Link as LinkIcon,
    Plus,
    Save,
    Search,
    Settings2,
    Trash2,
    UploadCloud,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import GestureMotionDialog from '@/components/cms/layouts/GestureMotionDialog.vue';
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
import pageEditorConfig from '@/configs/cms/page-editor.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    CmsMediaRecord,
    CmsNavigationRecord,
    CmsPageRecord,
    CmsPageStatus,
    CmsSectionRecord,
} from '@/types';

type EditorTab = 'general' | 'builder' | 'seo';
type WidthSpan = 'full' | 'two-thirds' | 'half' | 'third';
type SearchEngineKind = 'google' | 'bing';
type OgMediaKind = 'image' | 'video';
type OgMediaSource = 'upload' | 'url';

type DraftLocaleFields = {
    title: string;
    description: string;
    meta_title: string;
    meta_description: string;
    meta_keywords: string;
    og_title: string;
    og_description: string;
};

type DraftSectionEntry = {
    section_key: string;
    type: CmsSectionRecord['type'];
    payload: Record<string, unknown>;
    translations: Record<string, Record<string, unknown>>;
    sort_order: number;
    is_active: boolean;
};

type Props = {
    open: boolean;
    page?: CmsPageRecord | null;
    sectionsCatalog: CmsSectionRecord[];
    navigations: CmsNavigationRecord[];
    media: CmsMediaRecord[];
    locales: string[];
    defaultSortOrder?: number;
};

const props = withDefaults(defineProps<Props>(), {
    page: null,
    defaultSortOrder: 1,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [payload: { page: CmsPageRecord; isUpdate: boolean }];
    'update:media': [media: CmsMediaRecord[]];
    notify: [payload: { tone: 'success' | 'error'; message: string }];
}>();

const { t, locale: appLocale } = useI18n();
const styles = computed(() => resolveSlotClasses(pageEditorConfig));

const activeTab = ref<EditorTab>('general');
const activeLocale = ref<string>('en');
const searchEngine = ref<SearchEngineKind>('google');
const ogMediaSource = ref<OgMediaSource>('upload');
const isSaving = ref(false);
const isUploadingMedia = ref(false);
const mediaFileInput = ref<HTMLInputElement | null>(null);

const draggedPayload = ref<{
    source: 'palette' | 'canvas';
    sectionKey: string;
    canvasIndex?: number;
} | null>(null);

const sectionTypes: CmsSectionRecord['type'][] = [
    'hero',
    'features',
    'showcase',
    'articles',
    'faq',
    'cta',
    'ad_slot',
];

const expandedGroups = reactive<Record<string, boolean>>({
    hero: true,
    features: true,
    showcase: true,
    articles: true,
    faq: true,
    cta: true,
    ad_slot: true,
});

const draftForm = ref<{
    id: number | null;
    slug: string;
    status: Exclude<CmsPageStatus, 'deleted'>;
    is_nav_visible: boolean;
    sort_order: number;
    header_navigation_id: string;
    footer_navigation_id: string;
    tagsInput: string;
    canonical_url: string;
    robots: string;
    og_media_type: OgMediaKind;
    og_image: string;
    og_video_url: string;
}>({
    id: null,
    slug: '',
    status: 'published',
    is_nav_visible: true,
    sort_order: 1,
    header_navigation_id: 'none',
    footer_navigation_id: 'none',
    tagsInput: '',
    canonical_url: '',
    robots: 'index,follow',
    og_media_type: 'image',
    og_image: '',
    og_video_url: '',
});

const localeDrafts = reactive<Record<string, DraftLocaleFields>>({});
const draftSections = ref<DraftSectionEntry[]>([]);

const normalizedLocales = computed(() => {
    const valid = Array.isArray(props.locales)
        ? props.locales.filter(
              (loc): loc is string =>
                  typeof loc === 'string' && loc.trim().length > 0,
          )
        : [];

    return valid.length > 0 ? valid : ['en'];
});

const ensureLocaleBucket = (loc: string): DraftLocaleFields => {
    if (!localeDrafts[loc]) {
        localeDrafts[loc] = {
            title: '',
            description: '',
            meta_title: '',
            meta_description: '',
            meta_keywords: '',
            og_title: '',
            og_description: '',
        };
    }

    return localeDrafts[loc];
};

const hydrateFromPage = (): void => {
    activeTab.value = 'general';
    const preferredLocale = normalizedLocales.value.includes(appLocale.value)
        ? appLocale.value
        : normalizedLocales.value[0];
    activeLocale.value = preferredLocale;

    Object.keys(localeDrafts).forEach((key) => {
        delete localeDrafts[key];
    });

    const target = props.page;
    if (!target) {
        draftForm.value = {
            id: null,
            slug: '',
            status: 'published',
            is_nav_visible: true,
            sort_order: props.defaultSortOrder,
            header_navigation_id: 'none',
            footer_navigation_id: 'none',
            tagsInput: '',
            canonical_url: '',
            robots: 'index,follow',
            og_media_type: 'image',
            og_image: '',
            og_video_url: '',
        };
        normalizedLocales.value.forEach((loc) => ensureLocaleBucket(loc));
        draftSections.value = [];

        return;
    }

    const structured = (target.structured_data ?? {}) as Record<
        string,
        unknown
    >;
    const detectedMediaType: OgMediaKind =
        target.og_media_type === 'video' || structured.og_media_type === 'video'
            ? 'video'
            : 'image';
    const detectedVideoUrl =
        target.og_video_url ??
        (typeof structured.og_video_url === 'string'
            ? structured.og_video_url
            : '');

    draftForm.value = {
        id: target.id,
        slug: target.slug,
        status:
            target.status && target.status !== 'deleted'
                ? target.status
                : target.is_published
                  ? 'published'
                  : 'draft',
        is_nav_visible: target.is_nav_visible,
        sort_order: target.sort_order,
        header_navigation_id: target.header_navigation_id
            ? String(target.header_navigation_id)
            : 'none',
        footer_navigation_id: target.footer_navigation_id
            ? String(target.footer_navigation_id)
            : 'none',
        tagsInput: (target.tags ?? []).join(', '),
        canonical_url: target.canonical_url ?? '',
        robots: target.robots ?? 'index,follow',
        og_media_type: detectedMediaType,
        og_image: target.og_image ?? '',
        og_video_url: detectedVideoUrl,
    };

    normalizedLocales.value.forEach((loc) => {
        const fallbackIsCurrent = loc === preferredLocale || loc === 'en';
        localeDrafts[loc] = {
            title:
                target.translations?.title?.[loc] ??
                (fallbackIsCurrent ? target.title : ''),
            description:
                target.translations?.description?.[loc] ??
                (fallbackIsCurrent ? (target.description ?? '') : ''),
            meta_title:
                target.translations?.meta_title?.[loc] ??
                (fallbackIsCurrent ? (target.meta_title ?? '') : ''),
            meta_description:
                target.translations?.meta_description?.[loc] ??
                (fallbackIsCurrent ? (target.meta_description ?? '') : ''),
            meta_keywords:
                target.translations?.meta_keywords?.[loc] ??
                (fallbackIsCurrent ? (target.meta_keywords ?? '') : ''),
            og_title:
                target.translations?.og_title?.[loc] ??
                (fallbackIsCurrent ? (target.og_title ?? '') : ''),
            og_description:
                target.translations?.og_description?.[loc] ??
                (fallbackIsCurrent ? (target.og_description ?? '') : ''),
        };
    });

    draftSections.value = [...(target.sections ?? [])]
        .sort((a, b) => a.sort_order - b.sort_order)
        .map((section, idx) => ({
            section_key: section.section_key,
            type: section.type,
            payload: {
                ...section.payload,
                layoutWidth:
                    (section.payload?.layoutWidth as WidthSpan) ?? 'full',
            },
            translations: section.translations ?? {},
            sort_order: idx + 1,
            is_active: section.is_active,
        }));
};

watch(
    () => [props.open, props.page?.id],
    ([isOpen]) => {
        if (isOpen) {
            hydrateFromPage();
        }
    },
    { immediate: true },
);

const activeLocaleDraft = computed<DraftLocaleFields>(() =>
    ensureLocaleBucket(activeLocale.value),
);

const hasLocaleContent = (loc: string): boolean => {
    const bucket = localeDrafts[loc];
    if (!bucket) {
        return false;
    }

    return (
        bucket.title.trim().length > 0 || bucket.meta_title.trim().length > 0
    );
};

const selectedHeaderNav = computed(
    () =>
        props.navigations.find(
            (nav) => String(nav.id) === draftForm.value.header_navigation_id,
        ) ??
        props.navigations.find((nav) => nav.is_default) ??
        null,
);

const selectedFooterNav = computed(
    () =>
        props.navigations.find(
            (nav) => String(nav.id) === draftForm.value.footer_navigation_id,
        ) ??
        props.navigations.find((nav) => nav.is_default) ??
        null,
);

const uniqueCatalogSections = computed(() => {
    const seenKeys = new Map<string, CmsSectionRecord>();
    props.sectionsCatalog.forEach((sec) => {
        if (!seenKeys.has(sec.section_key)) {
            seenKeys.set(sec.section_key, sec);
        }
    });

    return Array.from(seenKeys.values());
});

const usedSectionKeys = computed(
    () => new Set(draftSections.value.map((sec) => sec.section_key)),
);

const availableCatalogByType = computed(() => {
    const grouped: Record<string, CmsSectionRecord[]> = {};
    sectionTypes.forEach((type) => {
        grouped[type] = uniqueCatalogSections.value.filter(
            (sec) =>
                sec.type === type &&
                !usedSectionKeys.value.has(sec.section_key),
        );
    });

    return grouped;
});

const getSectionDisplayTitle = (
    payload: Record<string, unknown>,
    fallbackKey: string,
): string => {
    const heading = payload.heading ?? payload.title ?? payload.badge;

    return typeof heading === 'string' && heading.trim() !== ''
        ? heading
        : fallbackKey;
};

const getWidthSpan = (payload: Record<string, unknown>): WidthSpan => {
    const val = payload.layoutWidth;
    if (
        val === 'full' ||
        val === 'two-thirds' ||
        val === 'half' ||
        val === 'third'
    ) {
        return val;
    }

    return 'full';
};

const resolveSpanClasses = (widthSpan: WidthSpan) =>
    resolveSlotClasses(pageEditorConfig, { widthSpan });

const normalizeSectionOrder = (): void => {
    draftSections.value = draftSections.value.map((item, index) => ({
        ...item,
        sort_order: index + 1,
    }));
};

const addSectionToCanvas = (
    catalogItem: CmsSectionRecord,
    targetIndex?: number,
): void => {
    if (usedSectionKeys.value.has(catalogItem.section_key)) {
        return;
    }

    const entry: DraftSectionEntry = {
        section_key: catalogItem.section_key,
        type: catalogItem.type,
        payload: {
            ...catalogItem.payload,
            layoutWidth:
                (catalogItem.payload?.layoutWidth as WidthSpan) ?? 'full',
        },
        translations: catalogItem.translations ?? {},
        sort_order: draftSections.value.length + 1,
        is_active: true,
    };

    const next = [...draftSections.value];
    if (targetIndex !== undefined && targetIndex >= 0) {
        next.splice(targetIndex, 0, entry);
    } else {
        next.push(entry);
    }
    draftSections.value = next;
    normalizeSectionOrder();
};

const removeSectionFromCanvas = (index: number): void => {
    draftSections.value = draftSections.value.filter((_, idx) => idx !== index);
    normalizeSectionOrder();
};

const moveCanvasSection = (index: number, delta: -1 | 1): void => {
    const target = index + delta;
    if (target < 0 || target >= draftSections.value.length) {
        return;
    }
    const next = [...draftSections.value];
    const [moved] = next.splice(index, 1);
    next.splice(target, 0, moved);
    draftSections.value = next;
    normalizeSectionOrder();
};

const setSectionWidth = (index: number, width: string): void => {
    const next = [...draftSections.value];
    const current = next[index];
    if (!current) {
        return;
    }
    current.payload = {
        ...current.payload,
        layoutWidth: width,
    };
    draftSections.value = next;
};

const onPaletteDragStart = (sectionKey: string): void => {
    draggedPayload.value = { source: 'palette', sectionKey };
};

const onCanvasDragStart = (index: number, sectionKey: string): void => {
    draggedPayload.value = { source: 'canvas', sectionKey, canvasIndex: index };
};

const onCanvasDrop = (targetIndex?: number): void => {
    const dragged = draggedPayload.value;
    draggedPayload.value = null;
    if (!dragged) {
        return;
    }

    if (dragged.source === 'palette') {
        const catalogItem = uniqueCatalogSections.value.find(
            (s) => s.section_key === dragged.sectionKey,
        );
        if (catalogItem) {
            addSectionToCanvas(catalogItem, targetIndex);
        }

        return;
    }

    if (
        dragged.source === 'canvas' &&
        dragged.canvasIndex !== undefined &&
        targetIndex !== undefined &&
        dragged.canvasIndex !== targetIndex
    ) {
        const next = [...draftSections.value];
        const [moved] = next.splice(dragged.canvasIndex, 1);
        next.splice(targetIndex, 0, moved);
        draftSections.value = next;
        normalizeSectionOrder();
    }
};

const filteredLibraryMedia = computed(() =>
    props.media.filter((item) =>
        draftForm.value.og_media_type === 'video'
            ? item.mime_type.startsWith('video/')
            : item.mime_type.startsWith('image/'),
    ),
);

const activeMediaPreviewUrl = computed(() =>
    draftForm.value.og_media_type === 'video'
        ? draftForm.value.og_video_url
        : draftForm.value.og_image,
);

const ogMediaUrl = computed<string>({
    get: () =>
        draftForm.value.og_media_type === 'video'
            ? draftForm.value.og_video_url
            : draftForm.value.og_image,
    set: (value: string) => {
        if (draftForm.value.og_media_type === 'video') {
            draftForm.value.og_video_url = value;
        } else {
            draftForm.value.og_image = value;
        }
    },
});

const selectMediaItem = (item: CmsMediaRecord): void => {
    if (draftForm.value.og_media_type === 'video') {
        draftForm.value.og_video_url = item.url;
    } else {
        draftForm.value.og_image = item.optimized_url || item.url;
    }
};

const onMediaFileSelected = async (event: Event): Promise<void> => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) {
        return;
    }

    isUploadingMedia.value = true;
    try {
        const formData = new FormData();
        formData.append('file', file);
        formData.append(
            'collection',
            draftForm.value.og_media_type === 'video' ? 'og_video' : 'og_image',
        );
        if (draftForm.value.id) {
            formData.append('public_page_id', String(draftForm.value.id));
        }

        const response = await fetch('/api/v1/cms/media', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
            },
            body: formData,
        });

        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsMediaRecord;
            message?: string;
        };

        if (!response.ok || !json.data) {
            emit('notify', {
                tone: 'error',
                message: json.message ?? t('Unable to upload media file.'),
            });

            return;
        }

        emit('update:media', [json.data, ...props.media]);
        selectMediaItem(json.data);
        emit('notify', {
            tone: 'success',
            message: t('Media uploaded and linked to OpenGraph.'),
        });
    } finally {
        isUploadingMedia.value = false;
        if (mediaFileInput.value) {
            mediaFileInput.value.value = '';
        }
    }
};

const serpUrlPreview = computed(() => {
    if (draftForm.value.canonical_url.trim() !== '') {
        return draftForm.value.canonical_url;
    }
    const cleanSlug = draftForm.value.slug.trim() || 'page';

    return `https://outo.test/${activeLocale.value}/${cleanSlug}`;
});

const serpTitlePreview = computed(
    () =>
        activeLocaleDraft.value.meta_title ||
        activeLocaleDraft.value.title ||
        t('Untitled Page'),
);

const serpDescPreview = computed(
    () =>
        activeLocaleDraft.value.meta_description ||
        activeLocaleDraft.value.description ||
        t(
            'Add a localized meta description to control search result snippets.',
        ),
);

const savePage = async (): Promise<void> => {
    isSaving.value = true;
    const isUpdate = draftForm.value.id !== null;
    const url = isUpdate
        ? `/api/v1/cms/pages/${draftForm.value.id}`
        : '/api/v1/cms/pages';
    const method = isUpdate ? 'PATCH' : 'POST';

    const primaryLoc =
        normalizedLocales.value.find(
            (loc) => (localeDrafts[loc]?.title ?? '').trim() !== '',
        ) ?? normalizedLocales.value[0];
    const primaryBucket = ensureLocaleBucket(primaryLoc);

    const translationsPayload: Record<string, Record<string, string | null>> = {
        title: {},
        description: {},
        meta_title: {},
        meta_description: {},
        meta_keywords: {},
        og_title: {},
        og_description: {},
    };

    normalizedLocales.value.forEach((loc) => {
        const bucket = ensureLocaleBucket(loc);
        translationsPayload.title[loc] = bucket.title || null;
        translationsPayload.description[loc] = bucket.description || null;
        translationsPayload.meta_title[loc] = bucket.meta_title || null;
        translationsPayload.meta_description[loc] =
            bucket.meta_description || null;
        translationsPayload.meta_keywords[loc] = bucket.meta_keywords || null;
        translationsPayload.og_title[loc] = bucket.og_title || null;
        translationsPayload.og_description[loc] = bucket.og_description || null;
    });

    const tags = draftForm.value.tagsInput
        .split(',')
        .map((item) => item.trim())
        .filter((item) => item.length > 0);

    const existingStructured =
        (props.page?.structured_data as Record<string, unknown> | null) ?? {};

    try {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({
                slug: draftForm.value.slug,
                title:
                    primaryBucket.title ||
                    draftForm.value.slug ||
                    'Untitled Page',
                description: primaryBucket.description || null,
                meta_title: primaryBucket.meta_title || null,
                meta_description: primaryBucket.meta_description || null,
                meta_keywords: primaryBucket.meta_keywords || null,
                canonical_url: draftForm.value.canonical_url || null,
                robots: draftForm.value.robots || 'index,follow',
                og_title: primaryBucket.og_title || null,
                og_description: primaryBucket.og_description || null,
                og_image: draftForm.value.og_image || null,
                structured_data: {
                    ...existingStructured,
                    og_media_type: draftForm.value.og_media_type,
                    og_video_url: draftForm.value.og_video_url || null,
                },
                status: draftForm.value.status,
                is_published: draftForm.value.status === 'published',
                is_nav_visible: draftForm.value.is_nav_visible,
                sort_order: Number(draftForm.value.sort_order) || 0,
                header_navigation_id:
                    draftForm.value.header_navigation_id !== 'none'
                        ? Number(draftForm.value.header_navigation_id)
                        : null,
                footer_navigation_id:
                    draftForm.value.footer_navigation_id !== 'none'
                        ? Number(draftForm.value.footer_navigation_id)
                        : null,
                tags,
                translations: translationsPayload,
                sections: draftSections.value.map((sec, idx) => ({
                    section_key: sec.section_key,
                    type: sec.type,
                    payload: sec.payload,
                    translations: sec.translations,
                    sort_order: idx + 1,
                    is_active: sec.is_active,
                })),
            }),
        });

        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsPageRecord;
            message?: string;
        };

        if (!response.ok || !json.data) {
            emit('notify', {
                tone: 'error',
                message: json.message ?? t('Unable to save public page.'),
            });

            return;
        }

        emit('saved', { page: json.data, isUpdate });
        emit('notify', {
            tone: 'success',
            message: isUpdate
                ? `${t('Updated')} "/${json.data.slug}".`
                : `${t('Created')} "/${json.data.slug}".`,
        });
        emit('update:open', false);
    } catch {
        emit('notify', {
            tone: 'error',
            message: t('Network error saving page.'),
        });
    } finally {
        isSaving.value = false;
    }
};
</script>

<template>
    <GestureMotionDialog
        :open="props.open"
        :title="
            draftForm.id ? t('Update Public Page') : t('Create Public Page')
        "
        :description="
            t(
                'Configure page settings across active languages, assemble section layouts, and tune search previews.',
            )
        "
        size="fullscreen"
        @update:open="emit('update:open', $event)"
    >
        <div :class="styles.root">
            <div :class="styles.tabsRow">
                <div :class="styles.tabsList">
                    <button
                        type="button"
                        :class="
                            activeTab === 'general'
                                ? styles.tabTriggerActive
                                : styles.tabTriggerIdle
                        "
                        @click="activeTab = 'general'"
                    >
                        <Settings2 :class="styles.iconXs" />
                        <span>{{ t('General & Navigation') }}</span>
                    </button>

                    <button
                        type="button"
                        :class="
                            activeTab === 'builder'
                                ? styles.tabTriggerActive
                                : styles.tabTriggerIdle
                        "
                        @click="activeTab = 'builder'"
                    >
                        <LayoutGrid :class="styles.iconXs" />
                        <span>{{ t('Builder') }}</span>
                        <Badge variant="secondary">
                            {{ draftSections.length }}
                        </Badge>
                    </button>

                    <button
                        type="button"
                        :class="
                            activeTab === 'seo'
                                ? styles.tabTriggerActive
                                : styles.tabTriggerIdle
                        "
                        @click="activeTab = 'seo'"
                    >
                        <Search :class="styles.iconXs" />
                        <span>{{ t('SEO & OpenGraph') }}</span>
                    </button>
                </div>

                <div :class="styles.localeSubTabs">
                    <button
                        v-for="loc in normalizedLocales"
                        :key="loc"
                        type="button"
                        :class="
                            activeLocale === loc
                                ? styles.localeSubTabActive
                                : styles.localeSubTabIdle
                        "
                        @click="activeLocale = loc"
                    >
                        <span
                            :class="
                                hasLocaleContent(loc)
                                    ? styles.localeFlagDot
                                    : styles.localeEmptyDot
                            "
                        />
                        <span>{{ loc.toUpperCase() }}</span>
                    </button>
                </div>
            </div>

            <div :class="styles.tabContentArea">
                <div v-if="activeTab === 'general'" :class="styles.splitTwo">
                    <div :class="styles.leftSeven">
                        <div :class="styles.sectionCard">
                            <div :class="styles.sectionCardTitle">
                                {{ t('Localized Content') }} ({{
                                    activeLocale.toUpperCase()
                                }})
                            </div>

                            <div :class="styles.fieldWrap">
                                <Label>
                                    {{ t('Page Title') }} ({{
                                        activeLocale.toUpperCase()
                                    }})
                                </Label>
                                <Input
                                    v-model="activeLocaleDraft.title"
                                    :placeholder="
                                        t('Enter localized page title')
                                    "
                                />
                            </div>

                            <div :class="styles.fieldWrap">
                                <Label>
                                    {{ t('Page Description') }} ({{
                                        activeLocale.toUpperCase()
                                    }})
                                </Label>
                                <textarea
                                    v-model="activeLocaleDraft.description"
                                    :class="styles.textareaInput"
                                    :placeholder="
                                        t(
                                            'Describe page purpose in this language',
                                        )
                                    "
                                />
                            </div>
                        </div>

                        <div :class="styles.sectionCard">
                            <div :class="styles.sectionCardTitle">
                                {{ t('Routing, Status & Navigation') }}
                            </div>

                            <div :class="styles.fieldGrid">
                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('Slug') }}</Label>
                                    <Input
                                        v-model="draftForm.slug"
                                        placeholder="home"
                                    />
                                </div>

                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('Page Status') }}</Label>
                                    <Select v-model="draftForm.status">
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="published">
                                                {{ t('Published') }}
                                            </SelectItem>
                                            <SelectItem value="need_review">
                                                {{ t('Need Review') }}
                                            </SelectItem>
                                            <SelectItem value="draft">
                                                {{ t('Draft') }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>

                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('Header Navigation') }}</Label>
                                    <Select
                                        v-model="draftForm.header_navigation_id"
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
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
                                </div>

                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('Footer Navigation') }}</Label>
                                    <Select
                                        v-model="draftForm.footer_navigation_id"
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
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
                                </div>

                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('Page Categories') }}</Label>
                                    <Input
                                        v-model="draftForm.tagsInput"
                                        placeholder="landing, product, company"
                                    />
                                </div>

                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('Sort Order') }}</Label>
                                    <Input
                                        v-model.number="draftForm.sort_order"
                                        type="number"
                                        min="0"
                                    />
                                </div>
                            </div>

                            <label :class="styles.checkboxRow">
                                <Checkbox
                                    :model-value="draftForm.is_nav_visible"
                                    @update:model-value="
                                        draftForm.is_nav_visible =
                                            $event === true
                                    "
                                />
                                <span>
                                    {{
                                        t(
                                            'Show page in public navigation menus',
                                        )
                                    }}
                                </span>
                            </label>
                        </div>
                    </div>

                    <div :class="styles.rightFive">
                        <div :class="styles.sectionCard">
                            <div :class="styles.canvasHeader">
                                <div :class="styles.sectionCardTitle">
                                    <Eye :class="styles.iconXs" />
                                    {{ t('Live Snapshot Preview') }}
                                </div>
                                <Badge variant="outline">
                                    {{ activeLocale.toUpperCase() }} /
                                    {{ draftForm.status }}
                                </Badge>
                            </div>

                            <div :class="styles.previewShell">
                                <div :class="styles.previewTopBar">
                                    <span>
                                        /{{ activeLocale }}/{{
                                            draftForm.slug || 'page'
                                        }}
                                    </span>
                                    <span>
                                        {{ draftSections.length }}
                                        {{ t('Sections') }}
                                    </span>
                                </div>

                                <div :class="styles.previewHeader">
                                    <span :class="styles.previewNavBrand">
                                        {{
                                            selectedHeaderNav?.brand_name ||
                                            selectedHeaderNav?.name ||
                                            'Outo CMS'
                                        }}
                                    </span>
                                    <div :class="styles.previewNavItems">
                                        <span
                                            v-for="link in (
                                                selectedHeaderNav?.nav_items ??
                                                []
                                            ).slice(0, 4)"
                                            :key="link.href"
                                        >
                                            {{ link.title }}
                                        </span>
                                    </div>
                                </div>

                                <div :class="styles.previewBody">
                                    <div :class="styles.previewHero">
                                        <div :class="styles.previewHeroTitle">
                                            {{
                                                activeLocaleDraft.title ||
                                                t('Untitled Page')
                                            }}
                                        </div>
                                        <div :class="styles.previewHeroDesc">
                                            {{
                                                activeLocaleDraft.description ||
                                                t(
                                                    'Page summary appears here once entered.',
                                                )
                                            }}
                                        </div>
                                    </div>

                                    <div :class="styles.previewSectionsGrid">
                                        <div
                                            v-for="sec in draftSections"
                                            :key="sec.section_key"
                                            :class="
                                                resolveSpanClasses(
                                                    getWidthSpan(sec.payload),
                                                ).previewSectionBlock
                                            "
                                        >
                                            <div
                                                :class="
                                                    styles.previewSectionKey
                                                "
                                            >
                                                {{ sec.type.toUpperCase() }}
                                            </div>
                                            <div
                                                :class="
                                                    styles.previewSectionTitle
                                                "
                                            >
                                                {{
                                                    getSectionDisplayTitle(
                                                        sec.payload,
                                                        sec.section_key,
                                                    )
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div :class="styles.previewFooter">
                                    <span>
                                        {{
                                            selectedFooterNav?.name ||
                                            t('Default Footer')
                                        }}
                                    </span>
                                    <span>
                                        {{
                                            selectedFooterNav?.copyright_text ||
                                            'Outo'
                                        }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    v-else-if="activeTab === 'builder'"
                    :class="styles.builderSplit"
                >
                    <div :class="styles.builderPaletteCol">
                        <div>
                            <div :class="styles.sectionCardTitle">
                                {{ t('Available Sections') }}
                            </div>
                            <div :class="styles.sectionCardDesc">
                                {{
                                    t(
                                        'Drag or add cards to the right canvas. Used sections leave this list.',
                                    )
                                }}
                            </div>
                        </div>

                        <div
                            v-for="type in sectionTypes"
                            :key="type"
                            :class="styles.paletteGroup"
                        >
                            <button
                                type="button"
                                :class="styles.paletteGroupHeader"
                                @click="
                                    expandedGroups[type] = !expandedGroups[type]
                                "
                            >
                                <span :class="styles.paletteGroupLeft">
                                    <ChevronDown
                                        v-if="expandedGroups[type]"
                                        :class="styles.iconXs"
                                    />
                                    <ChevronRight
                                        v-else
                                        :class="styles.iconXs"
                                    />
                                    <span>{{ type.toUpperCase() }}</span>
                                </span>
                                <Badge variant="secondary">
                                    {{
                                        (availableCatalogByType[type] ?? [])
                                            .length
                                    }}
                                </Badge>
                            </button>

                            <div
                                v-if="expandedGroups[type]"
                                :class="styles.paletteGroupItems"
                            >
                                <div
                                    v-for="card in availableCatalogByType[
                                        type
                                    ] ?? []"
                                    :key="card.section_key"
                                    draggable="true"
                                    :class="styles.paletteCard"
                                    @dragstart="
                                        onPaletteDragStart(card.section_key)
                                    "
                                >
                                    <div :class="styles.paletteCardMeta">
                                        <div :class="styles.paletteCardTitle">
                                            {{
                                                getSectionDisplayTitle(
                                                    card.payload,
                                                    card.section_key,
                                                )
                                            }}
                                        </div>
                                        <div :class="styles.paletteCardKey">
                                            {{ card.section_key }}
                                        </div>
                                    </div>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        @click="addSectionToCanvas(card)"
                                    >
                                        <Plus :class="styles.iconXs" />
                                    </Button>
                                </div>

                                <div
                                    v-if="
                                        (availableCatalogByType[type] ?? [])
                                            .length === 0
                                    "
                                    :class="styles.sectionCardDesc"
                                >
                                    {{ t('No unused sections in this group.') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div :class="styles.builderCanvasCol">
                        <div :class="styles.canvasHeader">
                            <div>
                                <div :class="styles.sectionCardTitle">
                                    {{ t('Page Layout Canvas') }}
                                </div>
                                <div :class="styles.sectionCardDesc">
                                    {{
                                        t(
                                            'Drag to reorder sections, resize width span, or remove back to palette.',
                                        )
                                    }}
                                </div>
                            </div>
                            <Badge variant="secondary">
                                {{ draftSections.length }} {{ t('Blocks') }}
                            </Badge>
                        </div>

                        <div
                            :class="styles.canvasGrid"
                            @dragover.prevent
                            @drop.self="onCanvasDrop()"
                        >
                            <div
                                v-for="(item, index) in draftSections"
                                :key="item.section_key"
                                draggable="true"
                                :class="
                                    resolveSpanClasses(
                                        getWidthSpan(item.payload),
                                    ).canvasItemCard
                                "
                                @dragstart="
                                    onCanvasDragStart(index, item.section_key)
                                "
                                @dragover.prevent
                                @drop.stop="onCanvasDrop(index)"
                            >
                                <div :class="styles.canvasItemHeader">
                                    <div :class="styles.canvasItemLeft">
                                        <GripVertical
                                            :class="[
                                                styles.iconSm,
                                                styles.canvasDragHandle,
                                            ]"
                                        />
                                        <Badge variant="outline">
                                            #{{ index + 1 }}
                                            {{ item.type }}
                                        </Badge>
                                        <span :class="styles.paletteCardTitle">
                                            {{
                                                getSectionDisplayTitle(
                                                    item.payload,
                                                    item.section_key,
                                                )
                                            }}
                                        </span>
                                    </div>

                                    <div :class="styles.canvasItemControls">
                                        <Select
                                            :model-value="
                                                getWidthSpan(item.payload)
                                            "
                                            @update:model-value="
                                                setSectionWidth(
                                                    index,
                                                    String($event),
                                                )
                                            "
                                        >
                                            <SelectTrigger
                                                :class="
                                                    styles.sizeSelectTrigger
                                                "
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="full">
                                                    100% (12/12)
                                                </SelectItem>
                                                <SelectItem value="two-thirds">
                                                    66% (8/12)
                                                </SelectItem>
                                                <SelectItem value="half">
                                                    50% (6/12)
                                                </SelectItem>
                                                <SelectItem value="third">
                                                    33% (4/12)
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>

                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            :disabled="index === 0"
                                            @click="
                                                moveCanvasSection(index, -1)
                                            "
                                        >
                                            <ArrowUp :class="styles.iconXs" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            :disabled="
                                                index ===
                                                draftSections.length - 1
                                            "
                                            @click="moveCanvasSection(index, 1)"
                                        >
                                            <ArrowDown :class="styles.iconXs" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            @click="
                                                removeSectionFromCanvas(index)
                                            "
                                        >
                                            <Trash2 :class="styles.iconXs" />
                                        </Button>
                                    </div>
                                </div>

                                <div :class="styles.canvasItemBody">
                                    <span>{{ item.section_key }}</span>
                                </div>
                            </div>

                            <div
                                v-if="draftSections.length === 0"
                                :class="styles.canvasEmpty"
                            >
                                <LayoutGrid :class="styles.iconSm" />
                                <span>
                                    {{
                                        t(
                                            'Drop or add section cards from the left panel to compose this page.',
                                        )
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else :class="styles.splitTwo">
                    <div :class="styles.leftSeven">
                        <div :class="styles.sectionCard">
                            <div :class="styles.sectionCardTitle">
                                {{ t('Localized SEO & OpenGraph') }} ({{
                                    activeLocale.toUpperCase()
                                }})
                            </div>

                            <div :class="styles.fieldGrid">
                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('Meta Title') }}</Label>
                                    <Input
                                        v-model="activeLocaleDraft.meta_title"
                                        :placeholder="t('Search snippet title')"
                                    />
                                </div>
                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('Meta Keywords') }}</Label>
                                    <Input
                                        v-model="
                                            activeLocaleDraft.meta_keywords
                                        "
                                        placeholder="outo, enterprise, cms"
                                    />
                                </div>
                            </div>

                            <div :class="styles.fieldWrap">
                                <Label>{{ t('Meta Description') }}</Label>
                                <textarea
                                    v-model="activeLocaleDraft.meta_description"
                                    :class="styles.textareaInput"
                                    :placeholder="
                                        t('Search engine snippet description')
                                    "
                                />
                            </div>

                            <div :class="styles.fieldGrid">
                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('OG Title') }}</Label>
                                    <Input
                                        v-model="activeLocaleDraft.og_title"
                                    />
                                </div>
                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('OG Description') }}</Label>
                                    <Input
                                        v-model="
                                            activeLocaleDraft.og_description
                                        "
                                    />
                                </div>
                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('Canonical URL') }}</Label>
                                    <Input
                                        v-model="draftForm.canonical_url"
                                        placeholder="https://outo.test/home"
                                    />
                                </div>
                                <div :class="styles.fieldWrap">
                                    <Label>{{ t('Robots') }}</Label>
                                    <Input v-model="draftForm.robots" />
                                </div>
                            </div>
                        </div>

                        <div :class="styles.sectionCard">
                            <div :class="styles.mediaToolbar">
                                <div>
                                    <div :class="styles.sectionCardTitle">
                                        {{ t('OpenGraph Media') }}
                                    </div>
                                    <div :class="styles.sectionCardDesc">
                                        {{
                                            t(
                                                'Upload an image or video, choose from library, or bind a URL.',
                                            )
                                        }}
                                    </div>
                                </div>

                                <div :class="styles.tabsList">
                                    <button
                                        type="button"
                                        :class="
                                            draftForm.og_media_type === 'image'
                                                ? styles.tabTriggerActive
                                                : styles.tabTriggerIdle
                                        "
                                        @click="
                                            draftForm.og_media_type = 'image'
                                        "
                                    >
                                        <ImageIcon :class="styles.iconXs" />
                                        {{ t('Image') }}
                                    </button>
                                    <button
                                        type="button"
                                        :class="
                                            draftForm.og_media_type === 'video'
                                                ? styles.tabTriggerActive
                                                : styles.tabTriggerIdle
                                        "
                                        @click="
                                            draftForm.og_media_type = 'video'
                                        "
                                    >
                                        <Film :class="styles.iconXs" />
                                        {{ t('Video') }}
                                    </button>
                                </div>
                            </div>

                            <div :class="styles.mediaToolbar">
                                <div :class="styles.tabsList">
                                    <button
                                        type="button"
                                        :class="
                                            ogMediaSource === 'upload'
                                                ? styles.tabTriggerActive
                                                : styles.tabTriggerIdle
                                        "
                                        @click="ogMediaSource = 'upload'"
                                    >
                                        <UploadCloud :class="styles.iconXs" />
                                        {{ t('Upload / Library') }}
                                    </button>
                                    <button
                                        type="button"
                                        :class="
                                            ogMediaSource === 'url'
                                                ? styles.tabTriggerActive
                                                : styles.tabTriggerIdle
                                        "
                                        @click="ogMediaSource = 'url'"
                                    >
                                        <LinkIcon :class="styles.iconXs" />
                                        {{ t('External Link') }}
                                    </button>
                                </div>

                                <Button
                                    v-if="ogMediaSource === 'upload'"
                                    variant="outline"
                                    size="sm"
                                    :disabled="isUploadingMedia"
                                    @click="mediaFileInput?.click()"
                                >
                                    <UploadCloud :class="styles.iconXs" />
                                    {{
                                        isUploadingMedia
                                            ? t('Uploading...')
                                            : t('Upload File')
                                    }}
                                </Button>
                                <input
                                    ref="mediaFileInput"
                                    type="file"
                                    :accept="
                                        draftForm.og_media_type === 'video'
                                            ? 'video/mp4,video/webm,video/quicktime'
                                            : 'image/*'
                                    "
                                    :class="styles.hiddenInput"
                                    @change="onMediaFileSelected"
                                />
                            </div>

                            <div
                                v-if="ogMediaSource === 'url'"
                                :class="styles.fieldWrap"
                            >
                                <Label>
                                    {{
                                        draftForm.og_media_type === 'video'
                                            ? t('Video URL')
                                            : t('Image URL')
                                    }}
                                </Label>
                                <Input
                                    v-model="ogMediaUrl"
                                    :placeholder="
                                        draftForm.og_media_type === 'video'
                                            ? 'https://cdn.example.com/preview.mp4'
                                            : '/storage/banner.webp or https://...'
                                    "
                                />
                            </div>

                            <div v-else :class="styles.mediaPickerGrid">
                                <button
                                    v-for="item in filteredLibraryMedia.slice(
                                        0,
                                        6,
                                    )"
                                    :key="item.id"
                                    type="button"
                                    :class="styles.mediaThumbCard"
                                    @click="selectMediaItem(item)"
                                >
                                    <img
                                        v-if="
                                            item.mime_type.startsWith('image/')
                                        "
                                        :src="item.thumb_url || item.url"
                                        :alt="item.name"
                                        :class="styles.mediaThumbImg"
                                    />
                                    <div
                                        v-else
                                        :class="styles.mediaThumbVideoBadge"
                                    >
                                        <Film :class="styles.iconSm" />
                                    </div>
                                    <div :class="styles.mediaThumbMeta">
                                        {{ item.name }}
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div :class="styles.rightFive">
                        <div :class="styles.sectionCard">
                            <div :class="styles.canvasHeader">
                                <div :class="styles.sectionCardTitle">
                                    <Globe :class="styles.iconXs" />
                                    {{ t('Search Engine Preview') }}
                                </div>

                                <div :class="styles.searchEngineTabs">
                                    <button
                                        type="button"
                                        :class="
                                            searchEngine === 'google'
                                                ? styles.localeSubTabActive
                                                : styles.localeSubTabIdle
                                        "
                                        @click="searchEngine = 'google'"
                                    >
                                        Google
                                    </button>
                                    <button
                                        type="button"
                                        :class="
                                            searchEngine === 'bing'
                                                ? styles.localeSubTabActive
                                                : styles.localeSubTabIdle
                                        "
                                        @click="searchEngine = 'bing'"
                                    >
                                        Bing
                                    </button>
                                </div>
                            </div>

                            <div :class="styles.serpCard">
                                <div :class="styles.serpBreadcrumb">
                                    {{
                                        searchEngine === 'google'
                                            ? serpUrlPreview
                                            : `Bing > ${serpUrlPreview}`
                                    }}
                                </div>
                                <div :class="styles.serpTitle">
                                    {{ serpTitlePreview }}
                                </div>
                                <div :class="styles.serpDesc">
                                    {{ serpDescPreview }}
                                </div>
                                <div :class="styles.serpMetaRow">
                                    <Badge variant="outline">
                                        {{ draftForm.robots }}
                                    </Badge>
                                    <span>{{
                                        activeLocale.toUpperCase()
                                    }}</span>
                                </div>
                            </div>

                            <div :class="styles.ogPreviewCard">
                                <div :class="styles.ogMediaBox">
                                    <img
                                        v-if="
                                            draftForm.og_media_type ===
                                                'image' && activeMediaPreviewUrl
                                        "
                                        :src="activeMediaPreviewUrl"
                                        :alt="serpTitlePreview"
                                        :class="styles.ogImagePreview"
                                    />
                                    <video
                                        v-else-if="
                                            draftForm.og_media_type ===
                                                'video' && activeMediaPreviewUrl
                                        "
                                        :src="activeMediaPreviewUrl"
                                        controls
                                        :class="styles.ogVideoPreview"
                                    />
                                    <Badge v-else variant="secondary">
                                        {{
                                            draftForm.og_media_type === 'video'
                                                ? t('No OG Video Selected')
                                                : t('No OG Image Selected')
                                        }}
                                    </Badge>
                                </div>
                                <div :class="styles.ogMetaBox">
                                    <div :class="styles.ogDomainText">
                                        outo.test ({{
                                            draftForm.og_media_type.toUpperCase()
                                        }})
                                    </div>
                                    <div :class="styles.ogTitleText">
                                        {{
                                            activeLocaleDraft.og_title ||
                                            serpTitlePreview
                                        }}
                                    </div>
                                    <div :class="styles.ogDescText">
                                        {{
                                            activeLocaleDraft.og_description ||
                                            serpDescPreview
                                        }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <template #footer>
            <div :class="styles.footerButtons">
                <Button variant="outline" @click="emit('update:open', false)">
                    {{ t('Cancel') }}
                </Button>
                <Button :disabled="isSaving" @click="savePage">
                    <Save :class="styles.iconSm" />
                    {{ isSaving ? t('Saving...') : t('Save Page') }}
                </Button>
            </div>
        </template>
    </GestureMotionDialog>
</template>
