<script setup lang="ts">
import { AnimatePresence, motion } from 'motion-v';
import { computed, ref } from 'vue';
import bannersConfig from '@/configs/main/banners.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { MainSystemBanner } from '@/types';
import NoticeBanner from './NoticeBanner.vue';

type Props = {
    banners: MainSystemBanner[];
};

const props = defineProps<Props>();

const dismissedIds = ref<string[]>([]);

const styles = computed(() => resolveSlotClasses(bannersConfig));

const visibleBanners = computed<MainSystemBanner[]>(() =>
    props.banners.filter((banner) => !dismissedIds.value.includes(banner.id)),
);

const handleDismiss = (id: string): void => {
    if (!dismissedIds.value.includes(id)) {
        dismissedIds.value = [...dismissedIds.value, id];
    }
};
</script>

<template>
    <div
        v-if="visibleBanners.length > 0"
        :class="styles.stack"
        data-test="system-banner-stack"
    >
        <AnimatePresence>
            <motion.div
                v-for="banner in visibleBanners"
                :key="banner.id"
                layout
                :initial="{ opacity: 0, y: -8 }"
                :animate="{ opacity: 1, y: 0 }"
                :exit="{ opacity: 0, y: -8, scale: 0.98 }"
                :transition="{ duration: 0.2, ease: 'easeOut' }"
            >
                <NoticeBanner :banner="banner" @dismiss="handleDismiss" />
            </motion.div>
        </AnimatePresence>
    </div>
</template>
