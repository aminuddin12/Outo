<script setup lang="ts">
import {
    Head,
    Link,
    resetLayoutProps,
    setLayoutProps,
    usePage,
} from '@inertiajs/vue3';
import { SlidersHorizontal } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch, watchEffect } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import workspaceConfig from '@/configs/cms/workspace.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import { cmsModuleLayouts } from '@/pages/cms';
import type {
    CmsKpiCard,
    CmsLayoutConfigData,
    CmsMediaRecord,
    CmsModuleData,
    CmsNavigationRecord,
    CmsPageInsightsData,
    CmsPageRecord,
    CmsPageTrackerData,
    CmsSectionRecord,
    CmsTagRecord,
} from '@/types';

type Props = {
    module: CmsModuleData;
    layoutConfig: CmsLayoutConfigData;
    kpis: CmsKpiCard[];
    pages: CmsPageRecord[];
    sections: CmsSectionRecord[];
    navigations: CmsNavigationRecord[];
    media: CmsMediaRecord[];
    tags: CmsTagRecord[];
    locales: string[];
    pageInsights?: CmsPageInsightsData;
    pageTracker?: CmsPageTrackerData;
};

const props = defineProps<Props>();

const page = usePage();
const { t } = useI18n();

const styles = computed(() =>
    resolveSlotClasses(workspaceConfig, {
        density: props.layoutConfig.density,
        surface: props.layoutConfig.surface_variant,
    }),
);

const pagesState = ref<CmsPageRecord[]>([...props.pages]);
const sectionsState = ref<CmsSectionRecord[]>([...props.sections]);
const navigationsState = ref<CmsNavigationRecord[]>([...props.navigations]);
const mediaState = ref<CmsMediaRecord[]>([...props.media]);
const tagsState = ref<CmsTagRecord[]>([...props.tags]);
const bannerFeedback = ref<{
    tone: 'success' | 'error';
    message: string;
} | null>(null);

const pagesLayoutRef = ref<{ openCreateDialog?: () => void } | null>(null);

watch(
    () => props.pages,
    (next) => {
        pagesState.value = [...next];
    },
);

watch(
    () => props.sections,
    (next) => {
        sectionsState.value = [...next];
    },
);

watch(
    () => props.navigations,
    (next) => {
        navigationsState.value = [...next];
    },
);

watch(
    () => props.media,
    (next) => {
        mediaState.value = [...next];
    },
);

watch(
    () => props.tags,
    (next) => {
        tagsState.value = [...next];
    },
);

const authRoles = computed<string[]>(
    () =>
        (
            page.props.auth as {
                roles?: string[];
            } | null
        )?.roles ?? [],
);

const isSuperadmin = computed(() => authRoles.value.includes('superadmin'));

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: t('CMS'), href: '/cms/pages' },
            { title: t(props.module.title), href: props.module.href },
        ],
    });
});

onBeforeUnmount(() => {
    resetLayoutProps();
});

const visibleKpis = computed(() => {
    const allowed = props.layoutConfig.visible_kpis;
    if (!allowed || allowed.length === 0) {
        return props.kpis.slice(0, 4);
    }

    return props.kpis.filter((item) => allowed.includes(item.id)).slice(0, 4);
});

const activeLayoutComponent = computed(
    () => cmsModuleLayouts[props.module.slug] ?? cmsModuleLayouts.articles,
);

const activeLayoutProps = computed(() => {
    if (props.module.slug === 'pages') {
        return {
            pages: pagesState.value,
            sections: sectionsState.value,
            navigations: navigationsState.value,
            media: mediaState.value,
            locales: props.locales,
            layoutConfig: props.layoutConfig,
            pageInsights: props.pageInsights,
            pageTracker: props.pageTracker,
        };
    }

    if (props.module.slug === 'sections') {
        return {
            sections: sectionsState.value,
            pages: pagesState.value,
            media: mediaState.value,
            locales: props.locales,
            layoutConfig: props.layoutConfig,
        };
    }

    if (props.module.slug === 'navigation') {
        return {
            navigations: navigationsState.value,
            pages: pagesState.value,
            layoutConfig: props.layoutConfig,
        };
    }

    return {
        moduleSlug: props.module.slug,
        moduleTitle: props.module.title,
        pages: pagesState.value,
        sections: sectionsState.value,
        media: mediaState.value,
        tags: tagsState.value,
        layoutConfig: props.layoutConfig,
    };
});

const onNotify = (payload: {
    tone: 'success' | 'error';
    message: string;
}): void => {
    bannerFeedback.value = payload;
};
</script>

<template>
    <Head :title="`CMS - ${t(props.module.title)}`" />

    <div :class="styles.root">
        <div :class="styles.headerBar">
            <div :class="styles.headerMeta">
                <div :class="styles.headerTitleRow">
                    <h1 :class="styles.headerTitle">
                        {{ t(props.module.title) }}
                    </h1>
                    <Badge variant="outline">{{ t('Public CMS') }}</Badge>
                </div>
                <p :class="styles.headerDescription">
                    {{ t(props.module.description) }}
                </p>
            </div>

            <div :class="styles.headerActions">
                <Button
                    v-if="props.module.slug === 'pages'"
                    size="sm"
                    @click="pagesLayoutRef?.openCreateDialog?.()"
                >
                    {{ t(props.module.primaryActionLabel) }}
                </Button>

                <Link v-if="isSuperadmin" href="/cp-settings/cms-layout">
                    <Button variant="outline" size="sm">
                        <SlidersHorizontal :class="styles.iconXs" />
                        <span>{{ t('Configure CMS Layout') }}</span>
                    </Button>
                </Link>
            </div>
        </div>

        <div
            v-if="bannerFeedback"
            :class="
                bannerFeedback.tone === 'success'
                    ? styles.statusAlert
                    : styles.errorAlert
            "
        >
            {{ bannerFeedback.message }}
        </div>

        <div :class="styles.kpiGrid">
            <div
                v-for="kpi in visibleKpis"
                :key="kpi.id"
                :class="styles.kpiCard"
            >
                <div :class="styles.kpiTop">
                    <span :class="styles.kpiTitle">{{ t(kpi.title) }}</span>
                    <Badge variant="secondary">{{ t(kpi.badge) }}</Badge>
                </div>
                <div :class="styles.kpiValue">{{ kpi.value }}</div>
                <p :class="styles.kpiSubtitle">{{ t(kpi.subtitle) }}</p>
            </div>
        </div>

        <component
            :is="activeLayoutComponent"
            ref="pagesLayoutRef"
            v-bind="activeLayoutProps"
            @update:pages="pagesState = $event"
            @update:sections="sectionsState = $event"
            @update:navigations="navigationsState = $event"
            @update:media="mediaState = $event"
            @update:tags="tagsState = $event"
            @notify="onNotify"
        />
    </div>
</template>
