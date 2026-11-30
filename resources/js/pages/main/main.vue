<script setup lang="ts">
import { Head, resetLayoutProps, setLayoutProps } from '@inertiajs/vue3';
import { Eye, Plus, RotateCcw, Save, SlidersHorizontal } from '@lucide/vue';
import { AnimatePresence, MotionConfig, motion } from 'motion-v';
import { computed, onBeforeUnmount, ref, watch, watchEffect } from 'vue';
import { SystemBannerStack } from '@/components/main/banners';
import { WidgetFormDialog, WidgetGridCanvas } from '@/components/main/layouts';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import pageConfig from '@/configs/main/page.json';
import widgetGridConfig from '@/configs/main/widget-grid.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    MainPanelWidgetConfig,
    MainSectionData,
    UserPanelLayoutData,
} from '@/types';

type Props = {
    section: MainSectionData;
    userLayout?: UserPanelLayoutData;
    width?: keyof typeof pageConfig.variants.width;
};

const props = withDefaults(defineProps<Props>(), {
    userLayout: undefined,
    width: 'full',
});

const { t } = useI18n();

const styles = computed(() =>
    resolveSlotClasses(pageConfig, {
        width: props.width,
    }),
);

const gridStyles = computed(() => resolveSlotClasses(widgetGridConfig));

const createFallbackLayout = (sectionSlug: string): UserPanelLayoutData => ({
    section_slug: sectionSlug,
    layout_mode: 'grid',
    columns: 12,
    density: 'comfortable',
    is_customized: false,
    widgets: [
        {
            id: 'kpis',
            type: 'kpi_cards',
            title: 'Key Metrics',
            visible: true,
            order: 1,
            colSpan: 12,
            size: 'normal',
            variant: 'elevated',
            cardShape: 'rounded',
            cardGroup: 'Overview',
            maxItems: 3,
            dataSource: 'section_overview',
        },
        {
            id: 'table',
            type: 'table',
            title: 'Data Table',
            visible: true,
            order: 2,
            colSpan: 7,
            size: 'normal',
            variant: 'default',
            dataSource: 'section_overview',
        },
        {
            id: 'chart',
            type: 'chart',
            title: 'Analytics Chart',
            visible: true,
            order: 3,
            colSpan: 5,
            size: 'normal',
            variant: 'bar',
            dataSource: 'section_overview',
        },
        {
            id: 'cards',
            type: 'feature_cards',
            title: 'Capability Cards',
            visible: true,
            order: 4,
            colSpan: 12,
            size: 'normal',
            variant: 'split',
            cardShape: 'rounded',
            cardGroup: 'Features',
            maxItems: 6,
            dataSource: 'section_overview',
        },
    ],
});

const cloneLayout = (source: UserPanelLayoutData): UserPanelLayoutData => ({
    ...source,
    widgets: source.widgets
        .filter((widget) => (widget.type as string) !== 'banner')
        .map((widget) => ({ ...widget })),
});

const layoutDraft = ref<UserPanelLayoutData>(
    cloneLayout(props.userLayout ?? createFallbackLayout(props.section.slug)),
);

const isEditing = ref(false);
const isSaving = ref(false);
const isDialogOpen = ref(false);
const editingWidget = ref<MainPanelWidgetConfig | null>(null);
const statusMessage = ref('');
const errorMessage = ref('');

watch(
    () => [props.section.slug, props.userLayout] as const,
    ([slug, incoming]) => {
        layoutDraft.value = cloneLayout(incoming ?? createFallbackLayout(slug));
        statusMessage.value = '';
        errorMessage.value = '';
    },
);

const hiddenWidgets = computed<MainPanelWidgetConfig[]>(() =>
    layoutDraft.value.widgets.filter((widget) => !widget.visible),
);

const dataCatalog = computed(() => props.section.dataSources?.catalog ?? []);

const openAddWidgetDialog = (): void => {
    editingWidget.value = null;
    isEditing.value = true;
    isDialogOpen.value = true;
};

const openConfigureWidgetDialog = (widget: MainPanelWidgetConfig): void => {
    editingWidget.value = { ...widget };
    isDialogOpen.value = true;
};

const handleSaveWidgetDialog = (savedWidget: MainPanelWidgetConfig): void => {
    const existingIndex = layoutDraft.value.widgets.findIndex(
        (item) => item.id === savedWidget.id,
    );

    if (existingIndex !== -1) {
        layoutDraft.value.widgets[existingIndex] = savedWidget;

        return;
    }

    const maxOrder = layoutDraft.value.widgets.reduce(
        (max, item) => Math.max(max, item.order),
        0,
    );

    layoutDraft.value.widgets.push({
        ...savedWidget,
        order: maxOrder + 1,
    });
};

const handleMoveWidget = (id: string, direction: -1 | 1): void => {
    const visible = [...layoutDraft.value.widgets]
        .filter((item) => item.visible)
        .sort((a, b) => a.order - b.order);

    const currentIndex = visible.findIndex((item) => item.id === id);
    const targetIndex = currentIndex + direction;

    if (
        currentIndex === -1 ||
        targetIndex < 0 ||
        targetIndex >= visible.length
    ) {
        return;
    }

    const currentOrder = visible[currentIndex].order;
    visible[currentIndex].order = visible[targetIndex].order;
    visible[targetIndex].order = currentOrder;
};

const handleReorderWidget = (draggedId: string, targetId: string): void => {
    const ordered = [...layoutDraft.value.widgets].sort(
        (a, b) => a.order - b.order,
    );
    const fromIndex = ordered.findIndex((item) => item.id === draggedId);
    const toIndex = ordered.findIndex((item) => item.id === targetId);

    if (fromIndex === -1 || toIndex === -1 || fromIndex === toIndex) {
        return;
    }

    const [moved] = ordered.splice(fromIndex, 1);
    ordered.splice(toIndex, 0, moved);

    ordered.forEach((item, index) => {
        item.order = index + 1;
    });

    layoutDraft.value.widgets = ordered;
};

const handleUpdateWidget = (
    id: string,
    patch: Partial<MainPanelWidgetConfig>,
): void => {
    const target = layoutDraft.value.widgets.find((item) => item.id === id);
    if (target) {
        Object.assign(target, patch);
    }
};

const handleDensityChange = (value: unknown): void => {
    if (value === 'compact' || value === 'comfortable' || value === 'relaxed') {
        layoutDraft.value.density = value;
    }
};

const handleModeChange = (value: unknown): void => {
    if (value === 'grid' || value === 'stacked') {
        layoutDraft.value.layout_mode = value;
    }
};

const handleSaveLayout = async (): Promise<void> => {
    isSaving.value = true;
    statusMessage.value = '';
    errorMessage.value = '';

    try {
        const response = await fetch(
            `/api/v1/main/layouts/${props.section.slug}`,
            {
                method: 'PUT',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    layout_mode: layoutDraft.value.layout_mode,
                    columns: layoutDraft.value.columns,
                    density: layoutDraft.value.density,
                    widgets: layoutDraft.value.widgets,
                }),
            },
        );

        const json = (await response.json().catch(() => ({}))) as {
            data?: UserPanelLayoutData;
            message?: string;
        };

        if (!response.ok) {
            errorMessage.value = json.message ?? t('Unable to save layout.');

            return;
        }

        if (json.data) {
            layoutDraft.value = cloneLayout(json.data);
        }

        statusMessage.value = t('Widget layout saved to your profile.');
        isEditing.value = false;
    } catch {
        errorMessage.value = t('Network error while saving layout.');
    } finally {
        isSaving.value = false;
    }
};

const handleResetLayout = async (): Promise<void> => {
    isSaving.value = true;
    statusMessage.value = '';
    errorMessage.value = '';

    try {
        const response = await fetch(
            `/api/v1/main/layouts/${props.section.slug}`,
            {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                },
            },
        );

        const json = (await response.json().catch(() => ({}))) as {
            data?: UserPanelLayoutData;
        };

        if (response.ok && json.data) {
            layoutDraft.value = cloneLayout(json.data);
            statusMessage.value = t('Layout reset to default preset.');
        }
    } finally {
        isSaving.value = false;
    }
};

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'Main Panel',
                href: '/main/pages',
            },
            {
                title: props.section.title,
                href: props.section.href,
            },
        ],
    });
});

onBeforeUnmount(() => {
    resetLayoutProps();
});
</script>

<template>
    <Head :title="t(props.section.title)" />

    <MotionConfig reduced-motion="user">
        <div :class="styles.main">
            <div :class="styles.header">
                <div :class="styles.headerMeta">
                    <div :class="styles.titleRow">
                        <h1 :class="styles.title">
                            {{ t(props.section.title) }}
                        </h1>
                        <Badge variant="outline">{{ t('Auth') }}</Badge>
                        <Badge variant="secondary">
                            {{ t(props.section.badge) }}
                        </Badge>
                        <Badge
                            v-if="layoutDraft.is_customized"
                            variant="default"
                        >
                            {{ t('Customized') }}
                        </Badge>
                    </div>
                    <p :class="styles.description">
                        {{ t(props.section.description) }}
                    </p>
                </div>

                <div :class="styles.headerControls">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        data-test="add-widget-button"
                        @click="openAddWidgetDialog"
                    >
                        <Plus :class="gridStyles.iconSmall" />
                        <span>{{ t('Add Widget') }}</span>
                    </Button>

                    <Button
                        type="button"
                        :variant="isEditing ? 'default' : 'outline'"
                        size="sm"
                        data-test="customize-layout-toggle"
                        @click="isEditing = !isEditing"
                    >
                        <SlidersHorizontal :class="gridStyles.iconSmall" />
                        <span>
                            {{
                                isEditing
                                    ? t('Done Customizing')
                                    : t('Customize Layout')
                            }}
                        </span>
                    </Button>
                </div>
            </div>

            <SystemBannerStack
                v-if="
                    props.section.systemBanners &&
                    props.section.systemBanners.length > 0
                "
                :banners="props.section.systemBanners"
            />

            <AnimatePresence>
                <motion.div
                    v-if="isEditing"
                    :initial="{ opacity: 0, y: -8 }"
                    :animate="{ opacity: 1, y: 0 }"
                    :exit="{ opacity: 0, y: -6 }"
                    :transition="{ duration: 0.2, ease: 'easeOut' }"
                    :class="gridStyles.customizerPanel"
                >
                    <div :class="gridStyles.customizerHeader">
                        <div :class="gridStyles.customizerTitleGroup">
                            <p :class="gridStyles.customizerTitle">
                                {{ t('Drag & Drop Widget Layout Customizer') }}
                            </p>
                            <p :class="gridStyles.customizerSubtitle">
                                {{
                                    t(
                                        'Drag widgets or cards to reorder, configure data sources, shapes, group counts, or insert a Quill editor widget.',
                                    )
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="openAddWidgetDialog"
                        >
                            <Plus :class="gridStyles.iconSmall" />
                            <span>{{ t('Add Widget / Card') }}</span>
                        </Button>
                    </div>

                    <div :class="gridStyles.customizerControls">
                        <div :class="gridStyles.customizerField">
                            <Label :class="gridStyles.customizerLabel">{{
                                t('Layout Mode')
                            }}</Label>
                            <Select
                                :model-value="layoutDraft.layout_mode"
                                @update:model-value="handleModeChange"
                            >
                                <SelectTrigger>
                                    <SelectValue
                                        :placeholder="t('Layout mode')"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="grid">
                                        {{ t('Responsive 12-Col Grid') }}
                                    </SelectItem>
                                    <SelectItem value="stacked">
                                        {{ t('Stacked Full Width') }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div :class="gridStyles.customizerField">
                            <Label :class="gridStyles.customizerLabel">{{
                                t('Spacing Density')
                            }}</Label>
                            <Select
                                :model-value="layoutDraft.density"
                                @update:model-value="handleDensityChange"
                            >
                                <SelectTrigger>
                                    <SelectValue :placeholder="t('Density')" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="compact">{{
                                        t('Compact')
                                    }}</SelectItem>
                                    <SelectItem value="comfortable">{{
                                        t('Comfortable')
                                    }}</SelectItem>
                                    <SelectItem value="relaxed">{{
                                        t('Relaxed')
                                    }}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div
                            v-if="hiddenWidgets.length > 0"
                            :class="gridStyles.customizerField"
                        >
                            <Label :class="gridStyles.customizerLabel">{{
                                t('Hidden Widgets')
                            }}</Label>
                            <div :class="gridStyles.actionGroup">
                                <Button
                                    v-for="widget in hiddenWidgets"
                                    :key="widget.id"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="
                                        handleUpdateWidget(widget.id, {
                                            visible: true,
                                        })
                                    "
                                >
                                    <Eye :class="gridStyles.iconSmall" />
                                    <span>{{
                                        t('Restore :name', {
                                            name: t(widget.title),
                                        })
                                    }}</span>
                                </Button>
                            </div>
                        </div>
                    </div>

                    <div :class="gridStyles.customizerFooter">
                        <div>
                            <span
                                v-if="statusMessage"
                                :class="gridStyles.statusText"
                            >
                                {{ statusMessage }}
                            </span>
                            <span
                                v-if="errorMessage"
                                :class="gridStyles.errorText"
                            >
                                {{ errorMessage }}
                            </span>
                        </div>
                        <div :class="gridStyles.actionGroup">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                :disabled="isSaving"
                                @click="handleResetLayout"
                            >
                                <RotateCcw :class="gridStyles.iconSmall" />
                                <span>{{ t('Reset Default') }}</span>
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                :disabled="isSaving"
                                @click="handleSaveLayout"
                            >
                                <Save :class="gridStyles.iconSmall" />
                                <span>{{
                                    isSaving ? t('Saving...') : t('Save Layout')
                                }}</span>
                            </Button>
                        </div>
                    </div>
                </motion.div>
            </AnimatePresence>

            <AnimatePresence mode="wait">
                <motion.div
                    :key="props.section.slug"
                    :initial="{ opacity: 0, y: 8 }"
                    :animate="{ opacity: 1, y: 0 }"
                    :exit="{ opacity: 0, y: -6 }"
                    :transition="{ duration: 0.2, ease: 'easeOut' }"
                    :class="styles.content"
                >
                    <WidgetGridCanvas
                        :section="props.section"
                        :layout="layoutDraft"
                        :editing="isEditing"
                        @move-widget="handleMoveWidget"
                        @reorder-widget="handleReorderWidget"
                        @configure-widget="openConfigureWidgetDialog"
                        @update-widget="handleUpdateWidget"
                        @add-widget="openAddWidgetDialog"
                    />
                </motion.div>
            </AnimatePresence>

            <WidgetFormDialog
                v-model:open="isDialogOpen"
                :widget="editingWidget"
                :catalog="dataCatalog"
                @save="handleSaveWidgetDialog"
            />
        </div>
    </MotionConfig>
</template>
