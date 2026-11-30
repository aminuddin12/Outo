<script setup lang="ts">
import { motion } from 'motion-v';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import cardsConfig from '@/configs/main/cards.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { MainCardShape, MainFeatureCard, MainWidgetSize } from '@/types';
import WidgetCard from './WidgetCard.vue';

type Props = {
    cards: MainFeatureCard[];
    columns?: keyof typeof cardsConfig.variants.columns;
    surface?: keyof typeof cardsConfig.variants.surface;
    shape?: MainCardShape;
    size?: MainWidgetSize;
    groupLabel?: string | null;
    maxItems?: number | null;
    cardOrder?: string[] | null;
    editing?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    columns: 'split',
    surface: 'elevated',
    shape: 'rounded',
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
        columns: props.columns,
        surface: props.surface,
        shape: props.shape,
        size: props.size,
    }),
);

const orderedCards = computed<MainFeatureCard[]>(() => {
    const items = [...props.cards];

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

    const currentTitles = orderedCards.value.map((item) => item.title);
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
            <Badge variant="outline">{{ orderedCards.length }}</Badge>
        </div>

        <div :class="styles.cardsGrid">
            <motion.div
                v-for="card in orderedCards"
                :key="card.title"
                layout
                :transition="{ type: 'spring', stiffness: 320, damping: 28 }"
                :draggable="props.editing"
                :class="[
                    styles.cardSlot,
                    draggingCard === card.title ? styles.cardDragging : '',
                    dragOverCard === card.title ? styles.cardDropTarget : '',
                ]"
                @dragstart="onCardDragStart(card.title, $event)"
                @dragover="onCardDragOver(card.title, $event)"
                @drop="onCardDrop(card.title, $event)"
                @dragend="onCardDragEnd($event)"
            >
                <WidgetCard
                    :title="$t(card.title)"
                    :description="$t(card.description)"
                    :badge="$t(card.badge)"
                    :surface="props.surface"
                    :shape="props.shape"
                    :size="props.size"
                    :draggable-handle="props.editing"
                />
            </motion.div>
        </div>
    </div>
</template>
