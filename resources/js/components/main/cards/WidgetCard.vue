<script setup lang="ts">
import { GripVertical } from '@lucide/vue';
import { computed } from 'vue';
import { InfoTooltip } from '@/components/main/tooltip';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import cardsConfig from '@/configs/main/cards.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { MainCardShape } from '@/types';

type Props = {
    title: string;
    description?: string;
    badge?: string;
    tooltipTitle?: string;
    tooltipDescription?: string;
    surface?: keyof typeof cardsConfig.variants.surface;
    shape?: MainCardShape;
    size?: keyof typeof cardsConfig.variants.size;
    draggableHandle?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    description: undefined,
    badge: undefined,
    tooltipTitle: undefined,
    tooltipDescription: undefined,
    surface: 'elevated',
    shape: 'rounded',
    size: 'normal',
    draggableHandle: false,
});

const styles = computed(() =>
    resolveSlotClasses(cardsConfig, {
        surface: props.surface,
        shape: props.shape,
        size: props.size,
    }),
);
</script>

<template>
    <Card :class="styles.card">
        <div v-if="props.draggableHandle" :class="styles.cardDragStrip">
            <span :class="styles.dragGrip">
                <GripVertical :class="styles.gripIcon" />
                <span>{{ $t('Drag card') }}</span>
            </span>
        </div>

        <CardHeader :class="styles.header">
            <div :class="styles.titleGroup">
                <CardTitle :class="styles.title">{{ props.title }}</CardTitle>
                <InfoTooltip
                    v-if="props.tooltipDescription"
                    :title="props.tooltipTitle ?? props.title"
                    :description="props.tooltipDescription"
                    :label="$t('About :title', { title: props.title })"
                />
            </div>
            <Badge v-if="props.badge" variant="secondary">
                {{ props.badge }}
            </Badge>
        </CardHeader>

        <CardContent>
            <CardDescription v-if="props.description">
                {{ props.description }}
            </CardDescription>
            <slot />
        </CardContent>

        <CardFooter v-if="$slots.footer">
            <slot name="footer" />
        </CardFooter>
    </Card>
</template>
