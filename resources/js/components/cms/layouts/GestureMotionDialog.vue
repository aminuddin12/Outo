<script setup lang="ts">
import { X } from '@lucide/vue';
import { useWindowSize } from '@vueuse/core';
import {
    AnimatePresence,
    Motion,
    animate,
    useMotionValue,
    useMotionValueEvent,
    useTransform,
} from 'motion-v';
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
    DialogTrigger,
} from 'reka-ui';
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';
import motionDialogConfig from '@/configs/cms/motion-dialog.json';
import { resolveSlotClasses } from '@/lib/variantConfig';

type Props = {
    open?: boolean;
    title: string;
    description?: string;
    triggerLabel?: string;
    width?: keyof typeof motionDialogConfig.variants.width;
    size?: keyof typeof motionDialogConfig.variants.size;
    showTrigger?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    open: false,
    description: '',
    triggerLabel: 'Open Dialog',
    width: 'xl',
    size: 'default',
    showTrigger: false,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const styles = computed(() =>
    resolveSlotClasses(motionDialogConfig, {
        width: props.size === 'fullscreen' ? 'screen' : props.width,
        size: props.size,
    }),
);

const isOpen = computed({
    get: (): boolean => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const inertiaTransition = {
    type: 'inertia' as const,
    bounceStiffness: 300,
    bounceDamping: 40,
    timeConstant: 300,
};

const staticTransition = {
    duration: 0.45,
    ease: [0.32, 0.72, 0, 1] as const,
};

const sheetMargin = computed(() => (props.size === 'fullscreen' ? 0 : 34));
const sheetRadius = 12;

let rootElement: HTMLElement | null = null;

onMounted(() => {
    rootElement = document.body.firstElementChild as HTMLElement | null;
});

const resetRootStyles = (): void => {
    if (!rootElement) {
        return;
    }
    rootElement.style.scale = '';
    rootElement.style.translate = '';
    rootElement.style.borderRadius = '';
};

onBeforeUnmount(() => {
    resetRootStyles();
});

const { height, width: windowWidth } = useWindowSize();
const h = computed(() =>
    Math.max((height.value || 800) - sheetMargin.value, 320),
);
const y = useMotionValue(h.value);

watch(
    isOpen,
    (openState) => {
        if (!openState) {
            y.set(h.value);
            resetRootStyles();
        } else {
            y.set(0);
        }
    },
    { immediate: true },
);

const bodyScale = useTransform(y, () => {
    if (props.size === 'fullscreen') {
        return 1;
    }
    const safeWidth = Math.max(windowWidth.value || 1024, 320);
    const ratio = (safeWidth - sheetMargin.value) / safeWidth;
    const progress = Math.min(Math.max(y.get() / h.value, 0), 1);

    return ratio + (1 - ratio) * progress;
});

const bodyTranslate = useTransform(y, () => {
    if (props.size === 'fullscreen') {
        return 0;
    }
    const progress = 1 - Math.min(Math.max(y.get() / h.value, 0), 1);

    return (sheetMargin.value - sheetRadius) * progress;
});

const bodyBorderRadius = useTransform(y, () => {
    if (props.size === 'fullscreen') {
        return 0;
    }
    const progress = 1 - Math.min(Math.max(y.get() / h.value, 0), 1);

    return sheetRadius * progress;
});

useMotionValueEvent(bodyScale, 'change', (value) => {
    if (rootElement && isOpen.value) {
        rootElement.style.scale = `${value}`;
    }
});

useMotionValueEvent(bodyTranslate, 'change', (value) => {
    if (rootElement && isOpen.value) {
        rootElement.style.translate = `0 ${value}px`;
    }
});

useMotionValueEvent(bodyBorderRadius, 'change', (value) => {
    if (rootElement && isOpen.value) {
        rootElement.style.borderRadius = `${value}px`;
    }
});

const handleDragEnd = (
    _event: unknown,
    info: { offset: { y: number }; velocity: { y: number } },
): void => {
    if (info.offset.y > (height.value || 800) * 0.45 || info.velocity.y > 10) {
        isOpen.value = false;
    } else {
        animate(y, 0, { ...inertiaTransition, min: 0, max: 0 });
    }
};
</script>

<template>
    <DialogRoot v-model:open="isOpen">
        <DialogTrigger v-if="showTrigger" :class="styles.triggerButton">
            {{ triggerLabel }}
        </DialogTrigger>

        <DialogPortal>
            <AnimatePresence multiple as="div">
                <DialogOverlay v-if="isOpen" as-child>
                    <Motion
                        :class="styles.overlay"
                        :initial="{ opacity: 0 }"
                        :animate="{ opacity: 1 }"
                        :exit="{ opacity: 0 }"
                        :transition="staticTransition"
                    />
                </DialogOverlay>

                <DialogContent v-if="isOpen" as-child>
                    <Motion
                        :class="styles.sheet"
                        :initial="{ y: h }"
                        :animate="{ y: 0 }"
                        :exit="{ y: h }"
                        :transition="staticTransition"
                        :style="{
                            y,
                            top: `${sheetMargin}px`,
                        }"
                        :drag="props.size === 'fullscreen' ? false : 'y'"
                        :drag-constraints="{ top: 0 }"
                        @drag-end="handleDragEnd"
                    >
                        <div
                            v-if="props.size !== 'fullscreen'"
                            :class="styles.handleWrap"
                        >
                            <div :class="styles.handleBar" />
                        </div>

                        <div :class="styles.innerContainer">
                            <div :class="styles.headerRow">
                                <div :class="styles.titleWrap">
                                    <DialogTitle :class="styles.title">
                                        {{ title }}
                                    </DialogTitle>
                                    <DialogDescription
                                        v-if="description"
                                        :class="styles.description"
                                    >
                                        {{ description }}
                                    </DialogDescription>
                                </div>

                                <DialogClose :class="styles.closeButton">
                                    <X :class="styles.closeIcon" />
                                </DialogClose>
                            </div>

                            <div :class="styles.scrollBody">
                                <slot />
                            </div>

                            <div v-if="$slots.footer" :class="styles.footerRow">
                                <slot name="footer" />
                            </div>
                        </div>
                    </Motion>
                </DialogContent>
            </AnimatePresence>
        </DialogPortal>
    </DialogRoot>
</template>
