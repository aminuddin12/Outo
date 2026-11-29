<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { AnimatePresence, motion } from 'motion-v';
import { computed } from 'vue';
import type { Component } from 'vue';
import pageConfig from '@/configs/public/page.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import { publicSectionRegistry } from '@/pages/public';
import type { PublicPageData, PublicSectionType } from '@/types';

type Props = {
    page: PublicPageData;
    rhythm?: keyof typeof pageConfig.variants.rhythm;
};

const props = withDefaults(defineProps<Props>(), {
    rhythm: 'default',
});

const styles = computed(() =>
    resolveSlotClasses(pageConfig, {
        rhythm: props.rhythm,
    }),
);

const resolveSectionComponent = (type: PublicSectionType): Component =>
    publicSectionRegistry[type];
</script>

<template>
    <Head :title="props.page.title" />

    <AnimatePresence mode="wait">
        <motion.div
            :key="props.page.slug"
            :initial="{ opacity: 0 }"
            :animate="{ opacity: 1 }"
            :exit="{ opacity: 0 }"
            :transition="{ duration: 0.2, ease: 'easeOut' }"
            :class="styles.page"
        >
            <component
                :is="resolveSectionComponent(block.type)"
                v-for="(block, index) in props.page.sections"
                :key="block.id"
                :section="block"
                :is-primary="index === 0"
            />
        </motion.div>
    </AnimatePresence>
</template>
