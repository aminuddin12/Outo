<script setup lang="ts">
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import LanguageButton from '@/components/LanguageButton.vue';
import NotificationButton from '@/components/NotificationButton.vue';
import { SearchDialog } from '@/components/search';
import ThemeButton from '@/components/ThemeButton.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import appSidebarHeaderConfig from '@/configs/ui/app-sidebar-header.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
    density?: keyof typeof appSidebarHeaderConfig.variants.density;
};

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
    density: 'default',
});

const styles = computed(() =>
    resolveSlotClasses(appSidebarHeaderConfig, {
        density: props.density,
    }),
);
</script>

<template>
    <header :class="styles.header">
        <div :class="styles.left">
            <SidebarTrigger :class="styles.trigger" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <div :class="styles.actions">
            <SearchDialog />
            <NotificationButton />
            <LanguageButton mode="user" />
            <ThemeButton />
        </div>
    </header>
</template>
