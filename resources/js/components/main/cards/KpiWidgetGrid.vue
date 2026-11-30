<script setup lang="ts">
import { motion } from 'motion-v';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import cardsConfig from '@/configs/main/cards.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { MainCardShape, MainHighlightItem, MainWidgetSize } from '@/types';
import WidgetCard from './WidgetCard.vue';

type Props = {
    highlights: MainHighlightItem[];
    surface?: keyof typeof cardsConfig.variants.surface;
    shape?: MainCardShape;
    columns?: keyof typeof cardsConfig.variants.columns;
    size?: MainWidgetSize;
    groupLabel?: string | null;
    maxItems?: number | null;
    cardOrder?: string[] | null;
    editing?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    surface: 'elevated',
    shape: 'rounded',
    columns: 'triple',
    size: 'normal',
    groupLabel: null,
    maxItems: null,
    cardOrder: null,
    editing: false,
});

const emit = defineEmits<{
    reorderCards: [order: string[]];
}>();

const draggingCard = ref<string | null>(null);
const dragOverCard = ref<string | null>(null);

const styles = computed(() =>
    resolveSlotClasses(cardsConfig, {
        surface: props.surface,
        shape: props.shape,
        columns: props.columns,
        size: props.size,
    }),
);

const orderedHighlights = computed<MainHighlightItem[]>(() => {
    const items = [...props.highlights];

    if (props.cardOrder && props.cardOrder.length > 0) {
        const orderIndex = new Map(
            props.cardOrder.map((key, idx) => [key, idx]),
        );

        items.sort((a, b) => {
            const idxA = orderIndex.get(a.title) ?? Number.MAX_SAFE_INTEGER;
            const idxB = orderIndex.get(b.title) ?? Number.MAX_SAFE_INTEGER;

            return idxA - idxB;
        });
    }

    if (props.maxItems && props.maxItems > 0) {
        return items.slice(0, props.maxItems);
    }

    return items;
});

const onCardDragStart = (title: string, event: DragEvent): void => {
    if (!props.editing) {
        return;
    }

    event.stopPropagation();
    draggingCard.value = title;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/card', title);
    }
};

const onCardDragOver = (title: string, event: DragEvent): void => {
    if (!props.editing || !draggingCard.value || draggingCard.value === title) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();
    dragOverCard.value = title;
};

const onCardDrop = (targetTitle: string, event: DragEvent): void => {
    if (!props.editing || !draggingCard.value) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    const currentTitles = orderedHighlights.value.map((item) => item.title);
    const fromIdx = currentTitles.indexOf(draggingCard.value);
    const toIdx = currentTitles.indexOf(targetTitle);

    if (fromIdx !== -1 && toIdx !== -1 && fromIdx !== toIdx) {
        const [moved] = currentTitles.splice(fromIdx, 1);
        currentTitles.splice(toIdx, 0, moved);
        emit('reorderCards', currentTitles);
    }

    draggingCard.value = null;
    dragOverCard.value = null;
};

const onCardDragEnd = (event: DragEvent): void => {
    event.stopPropagation();
    draggingCard.value = null;
    dragOverCard.value = null;
};
</script>

<template>
    <div :class="styles.containerWrap">
        <div v-if="props.groupLabel" :class="styles.groupBar">
            <span :class="styles.groupTitle">{{ $t(props.groupLabel) }}</span>
            <Badge variant="outline">{{ orderedHighlights.length }}</Badge>
        </div>

        <div :class="styles.kpiGrid">
            <motion.div
                v-for="item in orderedHighlights"
                :key="item.title"
                layout
                :transition="{ type: 'spring', stiffness: 320, damping: 28 }"
                :draggable="props.editing"
                :class="[
                    styles.cardSlot,
                    draggingCard === item.title ? styles.cardDragging : '',
                    dragOverCard === item.title ? styles.cardDropTarget : '',
                ]"
                @dragstart="onCardDragStart(item.title, $event)"
                @dragover="onCardDragOver(item.title, $event)"
                @drop="onCardDrop(item.title, $event)"
                @dragend="onCardDragEnd($event)"
            >
                <WidgetCard
                    :title="$t(item.title)"
                    :badge="$t(item.badge)"
                    :tooltip-title="$t(item.tooltipTitle)"
                    :tooltip-description="$t(item.tooltipDescription)"
                    :surface="props.surface"
                    :shape="props.shape"
                    :size="props.size"
                    :draggable-handle="props.editing"
                >
                    <div :class="styles.kpiContent">
                        <p :class="styles.kpiValue">{{ item.value }}</p>
                        <p :class="styles.kpiChange">{{ item.change }}</p>
                    </div>
                </WidgetCard>
            </motion.div>
        </div>
    </div>
</template>
