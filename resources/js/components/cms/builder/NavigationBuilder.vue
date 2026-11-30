<script setup lang="ts">
import {
    ArrowDown,
    ArrowUp,
    GripVertical,
    Link2,
    Plus,
    Save,
    Trash2,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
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
import type {
    CmsNavigationRecord,
    CmsPageRecord,
    PublicFooterColumn,
    PublicLink,
} from '@/types';

type Props = {
    navigations: CmsNavigationRecord[];
    pages: CmsPageRecord[];
};

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:navigations': [items: CmsNavigationRecord[]];
    'update:pages': [pages: CmsPageRecord[]];
    notify: [payload: { tone: 'success' | 'error'; message: string }];
}>();

const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(builderConfig));
const wStyles = computed(() => resolveSlotClasses(workspaceConfig));

const selectedId = ref<number | null>(props.navigations[0]?.id ?? null);
const isSaving = ref(false);
const draggedLinkIndex = ref<number | null>(null);
const assignPageId = ref<string>(String(props.pages[0]?.id ?? ''));

const draft = reactive<{
    id: number | null;
    name: string;
    slug: string;
    scope: 'combined' | 'header' | 'footer';
    style_variant: 'default' | 'minimal' | 'centered' | 'floating';
    brand_name: string;
    tagline: string;
    logo_url: string;
    copyright_text: string;
    is_default: boolean;
    is_active: boolean;
    nav_items: PublicLink[];
    cta_actions: { label: string; href: string; variant?: string }[];
    footer_columns: PublicFooterColumn[];
}>({
    id: null,
    name: '',
    slug: '',
    scope: 'combined',
    style_variant: 'default',
    brand_name: 'Outo',
    tagline: 'Modular Content & Operations Platform',
    logo_url: '',
    copyright_text: `© ${new Date().getFullYear()} Outo. All rights reserved.`,
    is_default: false,
    is_active: true,
    nav_items: [],
    cta_actions: [],
    footer_columns: [],
});

const loadPresetIntoDraft = (preset: CmsNavigationRecord): void => {
    selectedId.value = preset.id;
    draft.id = preset.id;
    draft.name = preset.name;
    draft.slug = preset.slug;
    draft.scope = preset.scope;
    draft.style_variant = preset.style_variant;
    draft.brand_name = preset.brand_name ?? '';
    draft.tagline = preset.tagline ?? '';
    draft.logo_url = preset.logo_url ?? '';
    draft.copyright_text = preset.copyright_text ?? '';
    draft.is_default = preset.is_default;
    draft.is_active = preset.is_active;
    draft.nav_items = (preset.nav_items ?? []).map((item, idx) => ({
        id: item.id ?? `nav-${idx}`,
        title: item.title,
        href: item.href,
        description: item.description ?? '',
        badge: item.badge ?? null,
        openInNewTab: Boolean(item.openInNewTab),
    }));
    draft.cta_actions = (preset.cta_actions ?? []).map((cta) => ({
        label: cta.label,
        href: cta.href,
        variant: cta.variant ?? 'default',
    }));
    draft.footer_columns = (preset.footer_columns ?? []).map((col, cIdx) => ({
        id: col.id ?? `col-${cIdx}`,
        title: col.title,
        links: (col.links ?? []).map((link) => ({
            title: link.title,
            href: link.href,
        })),
    }));
};

watch(
    () => props.navigations,
    (items) => {
        if (items.length === 0) {
            return;
        }
        const match =
            items.find((item) => item.id === selectedId.value) ?? items[0];
        if (match && draft.id === null) {
            loadPresetIntoDraft(match);
        }
    },
    { immediate: true },
);

const startNewPreset = (): void => {
    const suffix = Date.now().toString().slice(-4);
    selectedId.value = null;
    draft.id = null;
    draft.name = `Custom Preset ${suffix}`;
    draft.slug = `custom-nav-${suffix}`;
    draft.scope = 'combined';
    draft.style_variant = 'default';
    draft.brand_name = 'Outo';
    draft.tagline = 'Custom Public Experience';
    draft.logo_url = '';
    draft.copyright_text = `© ${new Date().getFullYear()} Outo. All rights reserved.`;
    draft.is_default = false;
    draft.is_active = true;
    draft.nav_items = [
        { id: 'link-1', title: 'Overview', href: '/', description: '' },
        { id: 'link-2', title: 'Offer', href: '/promo', description: '' },
    ];
    draft.cta_actions = [
        { label: 'Contact Sales', href: '/contact', variant: 'default' },
    ];
    draft.footer_columns = [
        {
            id: 'col-1',
            title: 'Links',
            links: [
                { title: 'Home', href: '/' },
                { title: 'Contact', href: '/contact' },
            ],
        },
    ];
};

const addNavItem = (): void => {
    draft.nav_items.push({
        id: `nav-${Date.now().toString().slice(-4)}`,
        title: 'New Link',
        href: '/',
        description: '',
        badge: null,
        openInNewTab: false,
    });
};

const removeNavItem = (index: number): void => {
    draft.nav_items.splice(index, 1);
};

const moveNavItem = (index: number, delta: number): void => {
    const target = index + delta;
    if (target < 0 || target >= draft.nav_items.length) {
        return;
    }
    const [moved] = draft.nav_items.splice(index, 1);
    draft.nav_items.splice(target, 0, moved);
};

const handleNavLinkDrop = (targetIndex: number): void => {
    if (
        draggedLinkIndex.value === null ||
        draggedLinkIndex.value === targetIndex
    ) {
        draggedLinkIndex.value = null;

        return;
    }
    const [moved] = draft.nav_items.splice(draggedLinkIndex.value, 1);
    draft.nav_items.splice(targetIndex, 0, moved);
    draggedLinkIndex.value = null;
};

const addCtaAction = (): void => {
    draft.cta_actions.push({
        label: 'Action',
        href: '/contact',
        variant: 'default',
    });
};

const addFooterColumn = (): void => {
    draft.footer_columns.push({
        id: `col-${Date.now().toString().slice(-4)}`,
        title: 'New Column',
        links: [{ title: 'Home', href: '/' }],
    });
};

const addFooterLink = (colIndex: number): void => {
    draft.footer_columns[colIndex]?.links.push({
        title: 'New Link',
        href: '/',
    });
};

const savePreset = async (): Promise<void> => {
    isSaving.value = true;
    const isUpdate = draft.id !== null;
    const url = isUpdate
        ? `/api/v1/cms/navigations/${draft.id}`
        : '/api/v1/cms/navigations';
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
                name: draft.name,
                slug: draft.slug,
                scope: draft.scope,
                style_variant: draft.style_variant,
                brand_name: draft.brand_name || null,
                tagline: draft.tagline || null,
                logo_url: draft.logo_url || null,
                copyright_text: draft.copyright_text || null,
                is_default: draft.is_default,
                is_active: draft.is_active,
                nav_items: draft.nav_items,
                cta_actions: draft.cta_actions,
                footer_columns: draft.footer_columns,
            }),
        });

        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsNavigationRecord;
            message?: string;
        };

        if (!response.ok || !json.data) {
            emit('notify', {
                tone: 'error',
                message: json.message ?? 'Unable to save navigation preset.',
            });

            return;
        }

        const updatedList = isUpdate
            ? props.navigations.map((item) =>
                  item.id === json.data?.id ? json.data : item,
              )
            : [...props.navigations, json.data];

        emit('update:navigations', updatedList);
        loadPresetIntoDraft(json.data);
        emit('notify', {
            tone: 'success',
            message: isUpdate
                ? 'Navigation preset updated.'
                : 'Navigation preset created.',
        });
    } catch {
        emit('notify', {
            tone: 'error',
            message: 'Network error saving navigation preset.',
        });
    } finally {
        isSaving.value = false;
    }
};

const deletePreset = async (id: number): Promise<void> => {
    const response = await fetch(`/api/v1/cms/navigations/${id}`, {
        method: 'DELETE',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    });

    if (response.ok) {
        const nextList = props.navigations.filter((n) => n.id !== id);
        emit('update:navigations', nextList);
        if (nextList[0]) {
            loadPresetIntoDraft(nextList[0]);
        } else {
            startNewPreset();
        }
        emit('notify', {
            tone: 'success',
            message: 'Navigation preset removed.',
        });
    }
};

const assignToSelectedPage = async (
    target: 'header' | 'footer' | 'both',
): Promise<void> => {
    if (!draft.id || !assignPageId.value) {
        emit('notify', {
            tone: 'error',
            message: 'Save the preset first before assigning to a page.',
        });

        return;
    }

    const body: Record<string, number | null> = {};
    if (target === 'header' || target === 'both') {
        body.header_navigation_id = draft.id;
    }
    if (target === 'footer' || target === 'both') {
        body.footer_navigation_id = draft.id;
    }

    const response = await fetch(`/api/v1/cms/pages/${assignPageId.value}`, {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
        },
        body: JSON.stringify(body),
    });

    const json = (await response.json().catch(() => ({}))) as {
        data?: CmsPageRecord;
        message?: string;
    };

    if (response.ok && json.data) {
        emit(
            'update:pages',
            props.pages.map((p) => (p.id === json.data?.id ? json.data : p)),
        );
        emit('notify', {
            tone: 'success',
            message: `Assigned preset "${draft.name}" to /${json.data.slug}.`,
        });
    } else {
        emit('notify', {
            tone: 'error',
            message: json.message ?? 'Unable to bind preset to page.',
        });
    }
};
</script>

<template>
    <div :class="styles.stackCol">
        <div :class="styles.toolbar">
            <div :class="styles.toolbarGroup">
                <Button
                    v-for="preset in navigations"
                    :key="preset.id"
                    type="button"
                    size="sm"
                    :variant="selectedId === preset.id ? 'default' : 'outline'"
                    @click="loadPresetIntoDraft(preset)"
                >
                    <span>{{ preset.name }}</span>
                    <Badge v-if="preset.is_default" variant="secondary">
                        {{ t('Default') }}
                    </Badge>
                </Button>
            </div>

            <div :class="styles.toolbarGroup">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    @click="startNewPreset"
                >
                    <Plus :class="styles.iconXs" />
                    <span>{{ t('New Preset') }}</span>
                </Button>
                <Button
                    v-if="draft.id"
                    type="button"
                    size="sm"
                    variant="destructive"
                    @click="deletePreset(draft.id)"
                >
                    <Trash2 :class="styles.iconXs" />
                    <span>{{ t('Delete') }}</span>
                </Button>
                <Button
                    type="button"
                    size="sm"
                    :disabled="isSaving"
                    @click="savePreset"
                >
                    <Save :class="styles.iconXs" />
                    <span>{{
                        isSaving ? t('Saving...') : t('Save Navigation Preset')
                    }}</span>
                </Button>
            </div>
        </div>

        <div :class="styles.builderGrid">
            <div :class="styles.leftCol">
                <div :class="styles.editorPanel">
                    <div :class="styles.editorHeader">
                        <div>
                            <h3 :class="styles.editorTitle">
                                {{ t('Preset Identity & Style') }}
                            </h3>
                            <p :class="styles.cardMeta">
                                {{
                                    t(
                                        'Bind this preset to any Public Page header or footer without changing templates.',
                                    )
                                }}
                            </p>
                        </div>
                        <Badge variant="outline">{{
                            draft.style_variant
                        }}</Badge>
                    </div>

                    <div :class="wStyles.formGrid">
                        <div :class="wStyles.formField">
                            <Label>{{ t('Preset Name') }}</Label>
                            <Input v-model="draft.name" />
                        </div>
                        <div :class="wStyles.formField">
                            <Label>{{ t('Slug') }}</Label>
                            <Input v-model="draft.slug" />
                        </div>
                        <div :class="wStyles.formField">
                            <Label>{{ t('Scope') }}</Label>
                            <Select v-model="draft.scope">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="combined">
                                        {{ t('Combined (Header & Footer)') }}
                                    </SelectItem>
                                    <SelectItem value="header">
                                        {{ t('Header Only') }}
                                    </SelectItem>
                                    <SelectItem value="footer">
                                        {{ t('Footer Only') }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div :class="wStyles.formField">
                            <Label>{{ t('Visual Variant') }}</Label>
                            <Select v-model="draft.style_variant">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="default">{{
                                        t('Default')
                                    }}</SelectItem>
                                    <SelectItem value="minimal">{{
                                        t('Minimal')
                                    }}</SelectItem>
                                    <SelectItem value="centered">{{
                                        t('Centered')
                                    }}</SelectItem>
                                    <SelectItem value="floating">{{
                                        t('Floating')
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div :class="wStyles.formField">
                            <Label>{{ t('Brand Name Override') }}</Label>
                            <Input v-model="draft.brand_name" />
                        </div>
                        <div :class="wStyles.formField">
                            <Label>{{ t('Footer Copyright') }}</Label>
                            <Input v-model="draft.copyright_text" />
                        </div>
                        <div :class="wStyles.formFieldFull">
                            <Label>{{ t('Tagline') }}</Label>
                            <Input v-model="draft.tagline" />
                        </div>
                        <div :class="wStyles.switchRow">
                            <div>
                                <p :class="styles.cardTitle">
                                    {{ t('Active Preset') }}
                                </p>
                                <p :class="styles.cardMeta">
                                    {{
                                        t(
                                            'Available for public page rendering.',
                                        )
                                    }}
                                </p>
                            </div>
                            <Checkbox
                                :model-value="draft.is_active"
                                @update:model-value="
                                    (val) => (draft.is_active = Boolean(val))
                                "
                            />
                        </div>
                        <div :class="wStyles.switchRow">
                            <div>
                                <p :class="styles.cardTitle">
                                    {{ t('Default Fallback') }}
                                </p>
                                <p :class="styles.cardMeta">
                                    {{
                                        t('Use as baseline preset identifier.')
                                    }}
                                </p>
                            </div>
                            <Checkbox
                                :model-value="draft.is_default"
                                @update:model-value="
                                    (val) => (draft.is_default = Boolean(val))
                                "
                            />
                        </div>
                    </div>
                </div>

                <div :class="styles.editorPanel">
                    <div :class="styles.editorHeader">
                        <div>
                            <h3 :class="styles.editorTitle">
                                {{ t('Drag & Drop Header Links') }}
                            </h3>
                            <p :class="styles.cardMeta">
                                {{
                                    t(
                                        'Reorder navigation items displayed inside the public top navbar.',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="addNavItem"
                        >
                            <Plus :class="styles.iconXs" />
                            <span>{{ t('Add Link') }}</span>
                        </Button>
                    </div>

                    <div :class="styles.repeaterList">
                        <div
                            v-for="(item, index) in draft.nav_items"
                            :key="item.id ?? index"
                            draggable="true"
                            :class="styles.repeaterItem"
                            @dragstart="draggedLinkIndex = index"
                            @dragover.prevent
                            @drop.prevent="handleNavLinkDrop(index)"
                        >
                            <div :class="styles.repeaterHead">
                                <div :class="styles.rowFlex">
                                    <span :class="styles.dragHandle">
                                        <GripVertical :class="styles.iconSm" />
                                    </span>
                                    <span :class="styles.cardTitle">
                                        {{
                                            t('Link #:number', {
                                                number: index + 1,
                                            })
                                        }}
                                    </span>
                                </div>
                                <div :class="styles.rowFlex">
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        @click="moveNavItem(index, -1)"
                                    >
                                        <ArrowUp :class="styles.iconXs" />
                                    </Button>
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        @click="moveNavItem(index, 1)"
                                    >
                                        <ArrowDown :class="styles.iconXs" />
                                    </Button>
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        @click="removeNavItem(index)"
                                    >
                                        <Trash2 :class="styles.iconXs" />
                                    </Button>
                                </div>
                            </div>

                            <div :class="styles.twoCols">
                                <Input
                                    :model-value="item.title"
                                    :placeholder="t('Label')"
                                    @update:model-value="
                                        (val) => (item.title = String(val))
                                    "
                                />
                                <Input
                                    :model-value="item.href"
                                    placeholder="/slug"
                                    @update:model-value="
                                        (val) => (item.href = String(val))
                                    "
                                />
                            </div>
                        </div>
                    </div>

                    <div :class="styles.editorHeader">
                        <h4 :class="styles.editorTitle">
                            {{ t('Header CTA Buttons') }}
                        </h4>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="addCtaAction"
                        >
                            <Plus :class="styles.iconXs" />
                            <span>{{ t('Add CTA') }}</span>
                        </Button>
                    </div>

                    <div :class="styles.repeaterList">
                        <div
                            v-for="(cta, idx) in draft.cta_actions"
                            :key="idx"
                            :class="styles.repeaterItem"
                        >
                            <div :class="styles.twoCols">
                                <Input
                                    v-model="cta.label"
                                    :placeholder="t('Button label')"
                                />
                                <div :class="styles.rowFlex">
                                    <Input
                                        v-model="cta.href"
                                        placeholder="/promo"
                                    />
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        @click="
                                            draft.cta_actions.splice(idx, 1)
                                        "
                                    >
                                        <Trash2 :class="styles.iconXs" />
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div :class="styles.editorPanel">
                    <div :class="styles.editorHeader">
                        <div>
                            <h3 :class="styles.editorTitle">
                                {{ t('Footer Columns Builder') }}
                            </h3>
                            <p :class="styles.cardMeta">
                                {{
                                    t(
                                        'Organize custom multi-column link groups for tailored page footers.',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="addFooterColumn"
                        >
                            <Plus :class="styles.iconXs" />
                            <span>{{ t('Add Column') }}</span>
                        </Button>
                    </div>

                    <div :class="styles.repeaterList">
                        <div
                            v-for="(col, colIdx) in draft.footer_columns"
                            :key="col.id ?? colIdx"
                            :class="styles.repeaterItem"
                        >
                            <div :class="styles.repeaterHead">
                                <Input
                                    v-model="col.title"
                                    :placeholder="t('Column title')"
                                />
                                <div :class="styles.rowFlex">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        @click="addFooterLink(colIdx)"
                                    >
                                        <Plus :class="styles.iconXs" />
                                        <span>{{ t('Link') }}</span>
                                    </Button>
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        @click="
                                            draft.footer_columns.splice(
                                                colIdx,
                                                1,
                                            )
                                        "
                                    >
                                        <Trash2 :class="styles.iconXs" />
                                    </Button>
                                </div>
                            </div>

                            <div
                                v-for="(link, linkIdx) in col.links"
                                :key="linkIdx"
                                :class="styles.twoCols"
                            >
                                <Input
                                    v-model="link.title"
                                    :placeholder="t('Link label')"
                                />
                                <div :class="styles.rowFlex">
                                    <Input
                                        v-model="link.href"
                                        placeholder="/path"
                                    />
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        @click="col.links.splice(linkIdx, 1)"
                                    >
                                        <Trash2 :class="styles.iconXs" />
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div :class="styles.rightCol">
                <div :class="styles.editorPanel">
                    <div :class="styles.editorHeader">
                        <div>
                            <h3 :class="styles.editorTitle">
                                {{ t('Assign Preset to Public Page') }}
                            </h3>
                            <p :class="styles.cardMeta">
                                {{
                                    t(
                                        'Bind this custom navigation or footer to any public page slug.',
                                    )
                                }}
                            </p>
                        </div>
                    </div>

                    <div :class="styles.repeaterList">
                        <div :class="styles.fieldGroup">
                            <Label>{{ t('Target Public Page') }}</Label>
                            <Select v-model="assignPageId">
                                <SelectTrigger>
                                    <SelectValue
                                        :placeholder="t('Choose page')"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="pageItem in pages"
                                        :key="pageItem.id"
                                        :value="String(pageItem.id)"
                                    >
                                        {{ pageItem.title }} (/{{
                                            pageItem.slug
                                        }})
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div :class="styles.rowFlex">
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                @click="assignToSelectedPage('header')"
                            >
                                <Link2 :class="styles.iconXs" />
                                <span>{{ t('Set Header Only') }}</span>
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                @click="assignToSelectedPage('footer')"
                            >
                                <Link2 :class="styles.iconXs" />
                                <span>{{ t('Set Footer Only') }}</span>
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                @click="assignToSelectedPage('both')"
                            >
                                <Link2 :class="styles.iconXs" />
                                <span>{{ t('Bind Both') }}</span>
                            </Button>
                        </div>
                    </div>
                </div>

                <div :class="styles.previewShell">
                    <div :class="styles.previewNavbar">
                        <div>
                            <p :class="styles.cardTitle">
                                {{ draft.brand_name || 'Outo' }}
                            </p>
                            <p :class="styles.cardMeta">{{ draft.tagline }}</p>
                        </div>
                        <div :class="styles.previewNavLinks">
                            <span
                                v-for="(link, idx) in draft.nav_items"
                                :key="idx"
                            >
                                {{ link.title }}
                            </span>
                        </div>
                        <div :class="styles.rowFlex">
                            <Badge
                                v-for="(cta, idx) in draft.cta_actions"
                                :key="idx"
                            >
                                {{ cta.label }}
                            </Badge>
                        </div>
                    </div>

                    <div :class="styles.previewFooter">
                        <div
                            v-for="(col, idx) in draft.footer_columns"
                            :key="idx"
                        >
                            <p :class="styles.previewFooterTitle">
                                {{ col.title }}
                            </p>
                            <ul :class="styles.previewFooterList">
                                <li
                                    v-for="(link, lIdx) in col.links"
                                    :key="lIdx"
                                >
                                    {{ link.title }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
