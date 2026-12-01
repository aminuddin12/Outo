<script setup lang="ts">
import {
    ArrowDown,
    ArrowUp,
    EyeOff,
    GripVertical,
    Plus,
    Settings2,
} from '@lucide/vue';
import { AnimatePresence, motion } from 'motion-v';
import { computed, ref } from 'vue';
import { CapabilityCardsWidget, KpiWidgetGrid } from '@/components/main/cards';
import { MetricChartWidget } from '@/components/main/charts';
import { DynamicDataEditor } from '@/components/main/editor';
import { SectionDataTable } from '@/components/main/tables';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import widgetGridConfig from '@/configs/main/widget-grid.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    EditorFieldSchema,
    MainChartVariant,
    MainEditorPreset,
    MainPanelWidgetConfig,
    MainSectionData,
    MainTableWidgetConfig,
    MainWidgetDataset,
    UserPanelLayoutData,
} from '@/types';

type Props = {
    section: MainSectionData;
    layout: UserPanelLayoutData;
    editing?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    editing: false,
});

const emit = defineEmits<{
    moveWidget: [id: string, direction: -1 | 1];
    reorderWidget: [draggedId: string, targetId: string];
    configureWidget: [widget: MainPanelWidgetConfig];
    updateWidget: [id: string, patch: Partial<MainPanelWidgetConfig>];
    addWidget: [];
}>();

const draggingId = ref<string | null>(null);
const dragOverId = ref<string | null>(null);
const editorDrafts = ref<Record<string, Record<string, unknown>>>({});

const containerStyles = computed(() =>
    resolveSlotClasses(widgetGridConfig, {
        density: props.layout.density,
        mode: props.layout.layout_mode,
    }),
);

const visibleWidgets = computed<MainPanelWidgetConfig[]>(() =>
    [...props.layout.widgets]
        .filter((widget) => widget.visible)
        .sort((a, b) => a.order - b.order),
);

const slotClassFor = (widget: MainPanelWidgetConfig): string => {
    const colSpanKey = String(
        widget.colSpan,
    ) as keyof typeof widgetGridConfig.variants.colSpan;

    return resolveSlotClasses(widgetGridConfig, {
        density: props.layout.density,
        mode: props.layout.layout_mode,
        colSpan: colSpanKey,
        size: widget.size,
    }).widgetSlot;
};

const dataSourceLabelFor = (widget: MainPanelWidgetConfig): string => {
    const key = widget.dataSource ?? 'section_overview';
    const match = props.section.dataSources?.catalog.find(
        (item) => item.key === key,
    );

    return match?.label ?? 'Overview';
};

const datasetFor = (widget: MainPanelWidgetConfig): MainWidgetDataset => {
    const key = widget.dataSource;

    if (
        key &&
        key !== 'section_overview' &&
        props.section.dataSources?.datasets[key]
    ) {
        return props.section.dataSources.datasets[key];
    }

    return {
        highlights: props.section.highlights,
        chart: props.section.chart,
        table: props.section.table,
        cards: props.section.cards,
    };
};

const asChartVariant = (variant: string): MainChartVariant =>
    variant === 'bar' ||
    variant === 'column' ||
    variant === 'donut' ||
    variant === 'pie' ||
    variant === 'trend' ||
    variant === 'area' ||
    variant === 'stacked' ||
    variant === 'radar'
        ? variant
        : 'bar';

const asCardSurface = (
    variant: string,
): 'elevated' | 'outlined' | 'muted' | 'accent' | 'bordered-left' =>
    variant === 'outlined' ||
    variant === 'muted' ||
    variant === 'accent' ||
    variant === 'bordered-left'
        ? variant
        : 'elevated';

const asCardColumns = (variant: string): 'split' | 'triple' | 'quad' | 'list' =>
    variant === 'triple' || variant === 'quad' || variant === 'list'
        ? variant
        : 'split';

const asEditorPreset = (variant: string): MainEditorPreset =>
    variant === 'email' || variant === 'chat' ? variant : 'article';

const editorFieldsFor = (preset: MainEditorPreset): EditorFieldSchema[] => {
    if (preset === 'chat') {
        return [
            {
                name: 'recipient',
                label: 'Channel / Recipient',
                type: 'text',
                placeholder: '#operations',
            },
            {
                name: 'tags',
                label: 'Mentions / Tags',
                type: 'tags',
                placeholder: 'urgent, ops',
            },
            {
                name: 'body',
                label: 'Message',
                type: 'richtext',
                preset: 'chat',
                colSpan: 2,
            },
        ];
    }

    if (preset === 'email') {
        return [
            {
                name: 'to',
                label: 'Recipient Email',
                type: 'email',
                placeholder: 'team@example.com',
            },
            {
                name: 'subject',
                label: 'Subject Line',
                type: 'text',
                placeholder: 'Campaign update',
            },
            {
                name: 'body',
                label: 'Email Body',
                type: 'richtext',
                preset: 'email',
                colSpan: 2,
            },
        ];
    }

    return [
        {
            name: 'title',
            label: 'Headline (News / Blog / Article)',
            type: 'text',
            placeholder: 'Enter headline',
            colSpan: 2,
        },
        {
            name: 'slug',
            label: 'Slug',
            type: 'text',
            placeholder: 'article-slug',
        },
        {
            name: 'tags',
            label: 'Tags',
            type: 'tags',
            placeholder: 'news, release',
        },
        {
            name: 'body',
            label: 'Article Body',
            type: 'richtext',
            preset: 'article',
            colSpan: 2,
        },
    ];
};

const draftForEditor = (
    widget: MainPanelWidgetConfig,
): Record<string, unknown> => {
    if (!editorDrafts.value[widget.id]) {
        editorDrafts.value[widget.id] = {
            title: '',
            slug: '',
            tags: [],
            body: '',
        };
    }

    return editorDrafts.value[widget.id];
};

const handleReorderCards = (id: string, cardOrder: string[]): void => {
    emit('updateWidget', id, { cardOrder });
};

const handleTableConfigUpdate = (
    id: string,
    tableConfig: MainTableWidgetConfig,
): void => {
    emit('updateWidget', id, { tableConfig });
};

const handleDragStart = (id: string, event: DragEvent): void => {
    if (!props.editing) {
        return;
    }

    draggingId.value = id;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', id);
    }
};

const handleDragOver = (id: string, event: DragEvent): void => {
    if (
        !props.editing ||
        draggingId.value === null ||
        draggingId.value === id
    ) {
        return;
    }

    event.preventDefault();
    dragOverId.value = id;
};

const handleDrop = (targetId: string, event: DragEvent): void => {
    if (!props.editing) {
        return;
    }

    event.preventDefault();
    const dragged =
        draggingId.value ?? event.dataTransfer?.getData('text/plain') ?? null;

    if (dragged && dragged !== targetId) {
        emit('reorderWidget', dragged, targetId);
    }

    draggingId.value = null;
    dragOverId.value = null;
};

const handleDragEnd = (): void => {
    draggingId.value = null;
    dragOverId.value = null;
};
</script>

<template>
    <div :class="containerStyles.canvas">
        <AnimatePresence>
            <motion.div
                v-for="(widget, index) in visibleWidgets"
                :key="widget.id"
                layout
                :initial="{ opacity: 0, scale: 0.97, y: 10 }"
                :animate="{ opacity: 1, scale: 1, y: 0 }"
                :exit="{ opacity: 0, scale: 0.95 }"
                :transition="{ type: 'spring', stiffness: 320, damping: 28 }"
                :draggable="props.editing"
                :class="slotClassFor(widget)"
                @dragstart="handleDragStart(widget.id, $event)"
                @dragover="handleDragOver(widget.id, $event)"
                @dragleave="
                    dragOverId === widget.id ? (dragOverId = null) : undefined
                "
                @drop="handleDrop(widget.id, $event)"
                @dragend="handleDragEnd"
            >
                <div
                    :class="[
                        containerStyles.widgetShell,
                        props.editing ? containerStyles.widgetShellEditing : '',
                        draggingId === widget.id
                            ? containerStyles.widgetDragging
                            : '',
                        dragOverId === widget.id
                            ? containerStyles.widgetDropTarget
                            : '',
                    ]"
                >
                    <div
                        v-if="props.editing"
                        :class="containerStyles.widgetToolbar"
                    >
                        <div :class="containerStyles.widgetToolbarLeft">
                            <span
                                :class="containerStyles.dragHandle"
                                title="Drag to reorder widget"
                            >
                                <GripVertical
                                    :class="containerStyles.iconSmall"
                                />
                            </span>
                            <Badge variant="outline">#{{ index + 1 }}</Badge>
                            <span :class="containerStyles.widgetToolbarLabel">
                                {{ $t(widget.title) }}
                            </span>
                            <Badge
                                variant="secondary"
                                :class="containerStyles.widgetSourceBadge"
                            >
                                {{ $t(dataSourceLabelFor(widget)) }}
                            </Badge>
                        </div>

                        <div :class="containerStyles.widgetToolbarActions">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :class="containerStyles.widgetToolbarButton"
                                :aria-label="$t('Configure widget')"
                                @click="emit('configureWidget', widget)"
                            >
                                <Settings2 :class="containerStyles.iconSmall" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :class="containerStyles.widgetToolbarButton"
                                :disabled="index === 0"
                                :aria-label="$t('Move widget up')"
                                @click="emit('moveWidget', widget.id, -1)"
                            >
                                <ArrowUp :class="containerStyles.iconSmall" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :class="containerStyles.widgetToolbarButton"
                                :disabled="index === visibleWidgets.length - 1"
                                :aria-label="$t('Move widget down')"
                                @click="emit('moveWidget', widget.id, 1)"
                            >
                                <ArrowDown :class="containerStyles.iconSmall" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :class="containerStyles.widgetToolbarButton"
                                :aria-label="$t('Hide widget')"
                                @click="
                                    emit('updateWidget', widget.id, {
                                        visible: false,
                                    })
                                "
                            >
                                <EyeOff :class="containerStyles.iconSmall" />
                            </Button>
                        </div>
                    </div>

                    <div :class="containerStyles.widgetBody">
                        <KpiWidgetGrid
                            v-if="widget.type === 'kpi_cards'"
                            :highlights="datasetFor(widget).highlights"
                            :surface="asCardSurface(widget.variant)"
                            :shape="widget.cardShape ?? 'rounded'"
                            :size="widget.size"
                            :group-label="widget.cardGroup"
                            :max-items="widget.maxItems"
                            :card-order="widget.cardOrder"
                            :editing="props.editing"
                            @reorder-cards="
                                handleReorderCards(widget.id, $event)
                            "
                        />

                        <SectionDataTable
                            v-else-if="widget.type === 'table'"
                            :table="datasetFor(widget).table"
                            :density="
                                props.layout.density === 'compact'
                                    ? 'compact'
                                    : 'comfortable'
                            "
                            :table-config="widget.tableConfig"
                            @update-config="
                                handleTableConfigUpdate(widget.id, $event)
                            "
                        />

                        <MetricChartWidget
                            v-else-if="widget.type === 'chart'"
                            :chart="datasetFor(widget).chart"
                            :variant="asChartVariant(widget.variant)"
                            :density="
                                props.layout.density === 'compact'
                                    ? 'compact'
                                    : 'comfortable'
                            "
                            :editing="props.editing"
                        />

                        <CapabilityCardsWidget
                            v-else-if="widget.type === 'feature_cards'"
                            :cards="datasetFor(widget).cards"
                            :columns="asCardColumns(widget.variant)"
                            :shape="widget.cardShape ?? 'rounded'"
                            :size="widget.size"
                            :group-label="widget.cardGroup"
                            :max-items="widget.maxItems"
                            :card-order="widget.cardOrder"
                            :editing="props.editing"
                            @reorder-cards="
                                handleReorderCards(widget.id, $event)
                            "
                        />

                        <DynamicDataEditor
                            v-else-if="widget.type === 'editor'"
                            mode="card"
                            :title="$t(widget.title)"
                            :description="
                                $t(
                                    'Compose formatted content or records using Quill 2.0.3.',
                                )
                            "
                            :fields="
                                editorFieldsFor(asEditorPreset(widget.variant))
                            "
                            :model-value="draftForEditor(widget)"
                            :active-preset="asEditorPreset(widget.variant)"
                            :size="widget.size"
                            @update:model-value="
                                editorDrafts[widget.id] = $event
                            "
                        />
                    </div>
                </div>
            </motion.div>
        </AnimatePresence>

        <div
            v-if="visibleWidgets.length === 0"
            :class="containerStyles.emptyWidgets"
        >
            <p :class="containerStyles.customizerTitle">
                {{ $t('No active widgets') }}
            </p>
            <p :class="containerStyles.customizerSubtitle">
                {{
                    $t(
                        'Add a new widget or restore hidden blocks to populate this page.',
                    )
                }}
            </p>
            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="emit('addWidget')"
            >
                <Plus :class="containerStyles.iconSmall" />
                <span>{{ $t('Add Widget') }}</span>
            </Button>
        </div>
    </div>
</template>
