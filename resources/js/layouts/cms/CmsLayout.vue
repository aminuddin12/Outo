<script setup lang="ts">
import { MotionConfig } from 'motion-v';
import { computed } from 'vue';
import cmsLayoutConfig from '@/configs/cms/layout.json';
import CmsFooter from '@/layouts/cms/CmsFooter.vue';
import CmsNavBar from '@/layouts/cms/CmsNavBar.vue';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicSiteMetadata } from '@/types';

type Props = {
    site?: PublicSiteMetadata;
    surface?: keyof typeof cmsLayoutConfig.variants.surface;
};

const props = withDefaults(defineProps<Props>(), {
    site: undefined,
    surface: 'default',
});

const styles = computed(() =>
    resolveSlotClasses(cmsLayoutConfig, {
        surface: props.surface,
    }),
);
</script>

<template>
    <MotionConfig reduced-motion="user">
        <div :class="styles.shell">
            <CmsNavBar :site="props.site" />
            <main :class="styles.main">
                <slot />
            </main>
            <CmsFooter :site="props.site" />
        </div>
    </MotionConfig>
</template>
