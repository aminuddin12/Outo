<script setup lang="ts">
import { Head, resetLayoutProps, setLayoutProps } from '@inertiajs/vue3';
import { AnimatePresence, MotionConfig, motion } from 'motion-v';
import { computed, onBeforeUnmount, watchEffect } from 'vue';
import type { Component } from 'vue';
import { Badge } from '@/components/ui/badge';
import pageConfig from '@/configs/main/page.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import { mainSectionLayouts } from '@/pages/main';
import type { MainSectionData } from '@/types';

type Props = {
    section: MainSectionData;
    width?: keyof typeof pageConfig.variants.width;
};

const props = withDefaults(defineProps<Props>(), {
    width: 'full',
});

const styles = computed(() =>
    resolveSlotClasses(pageConfig, {
        width: props.width,
    }),
);

const activeLayoutComponent = computed<Component>(
    () =>
        mainSectionLayouts[props.section.layoutVariant] ??
        mainSectionLayouts.pages,
);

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
    <Head :title="props.section.title" />

    <MotionConfig reduced-motion="user">
        <div :class="styles.main">
            <div :class="styles.header">
                <div :class="styles.headerMeta">
                    <div :class="styles.titleRow">
                        <h1 :class="styles.title">{{ props.section.title }}</h1>
                        <Badge variant="outline">Auth</Badge>
                        <Badge variant="secondary">{{
                            props.section.badge
                        }}</Badge>
                    </div>
                    <p :class="styles.description">
                        {{ props.section.description }}
                    </p>
                </div>
            </div>

            <AnimatePresence mode="wait">
                <motion.div
                    :key="props.section.slug"
                    :initial="{ opacity: 0, y: 8 }"
                    :animate="{ opacity: 1, y: 0 }"
                    :exit="{ opacity: 0, y: -6 }"
                    :transition="{ duration: 0.2, ease: 'easeOut' }"
                    :class="styles.content"
                >
                    <component
                        :is="activeLayoutComponent"
                        :section="props.section"
                    />
                </motion.div>
            </AnimatePresence>
        </div>
    </MotionConfig>
</template>
