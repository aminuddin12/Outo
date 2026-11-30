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
import {
    CmsCollectionLayout,
    CmsNavigationLayout,
    CmsPagesLayout,
    CmsSectionsLayout,
} from '@/components/cms/layouts';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import workspaceConfig from '@/configs/cms/workspace.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type {
    CmsKpiCard,
    CmsLayoutConfigData,
    CmsMediaRecord,
    CmsModuleData,
    CmsNavigationRecord,
    CmsPageRecord,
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

const banner = ref<{ tone: 'success' | 'error'; message: string } | null>(null);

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

const isSuperadmin = computed(() => {
    const auth = page.props.auth as
        | { roles?: string[]; permissions?: string[] }
        | undefined;

    return Boolean(
        auth?.roles?.includes('superadmin') ||
        auth?.permissions?.includes('cms.layout.manage'),
    );
});

const visibleKpis = computed(() => {
    const allowed = props.layoutConfig.visible_kpis;
    if (!allowed || allowed.length === 0) {
        return props.kpis.slice(0, 4);
    }

    return props.kpis.filter((kpi) => allowed.includes(kpi.id)).slice(0, 4);
});

const handleNotify = (payload: {
    tone: 'success' | 'error';
    message: string;
}): void => {
    banner.value = payload;
    window.setTimeout(() => {
        if (banner.value?.message === payload.message) {
            banner.value = null;
        }
    }, 4500);
};

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'CMS',
                href: '/cms/pages',
            },
            {
                title: props.module.title,
                href: props.module.href,
            },
        ],
    });
});

onBeforeUnmount(() => {
    resetLayoutProps();
});
</script>

<template>
    <Head :title="t(module.title)" />

    <div :class="styles.root">
        <div :class="styles.headerBar">
            <div :class="styles.headerMeta">
                <div :class="styles.headerTitleRow">
                    <h1 :class="styles.headerTitle">{{ t(module.title) }}</h1>
                    <Badge variant="secondary">{{ t('Live Database') }}</Badge>
                </div>
                <p :class="styles.headerDescription">
                    {{ t(module.description) }}
                </p>
            </div>

            <div :class="styles.headerActions">
                <Button
                    v-if="isSuperadmin"
                    type="button"
                    size="sm"
                    variant="outline"
                    as-child
                >
                    <Link href="/cp-settings/cms-layout">
                        <SlidersHorizontal :class="styles.iconXs" />
                        <span>{{ t('Superadmin Layout Config') }}</span>
                    </Link>
                </Button>
            </div>
        </div>

        <div
            v-if="banner"
            :class="
                banner.tone === 'success'
                    ? styles.statusAlert
                    : styles.errorAlert
            "
        >
            {{ banner.message }}
        </div>

        <div :class="styles.kpiGrid">
            <div
                v-for="kpi in visibleKpis"
                :key="kpi.id"
                :class="styles.kpiCard"
            >
                <div :class="styles.kpiTop">
                    <span :class="styles.kpiTitle">{{ t(kpi.title) }}</span>
                    <Badge variant="outline">{{ t(kpi.badge) }}</Badge>
                </div>
                <div :class="styles.kpiValue">{{ kpi.value }}</div>
                <p :class="styles.kpiSubtitle">{{ t(kpi.subtitle) }}</p>
            </div>
        </div>

        <CmsPagesLayout
            v-if="module.slug === 'pages'"
            :pages="pagesState"
            :navigations="navigationsState"
            :media="mediaState"
            :locales="locales"
            :layout-config="layoutConfig"
            @update:pages="(val) => (pagesState = val)"
            @update:media="(val) => (mediaState = val)"
            @notify="handleNotify"
        />

        <CmsSectionsLayout
            v-else-if="module.slug === 'sections'"
            :sections="sectionsState"
            :pages="pagesState"
            :media="mediaState"
            :locales="locales"
            @update:sections="(val) => (sectionsState = val)"
            @update:media="(val) => (mediaState = val)"
            @notify="handleNotify"
        />

        <CmsNavigationLayout
            v-else-if="module.slug === 'navigation'"
            :navigations="navigationsState"
            :pages="pagesState"
            @update:navigations="(val) => (navigationsState = val)"
            @update:pages="(val) => (pagesState = val)"
            @notify="handleNotify"
        />

        <CmsCollectionLayout
            v-else
            :module-slug="module.slug"
            :pages="pagesState"
            :sections="sectionsState"
            :media="mediaState"
            :tags="tagsState"
            :layout-config="layoutConfig"
            @update:media="(val) => (mediaState = val)"
            @update:tags="(val) => (tagsState = val)"
            @notify="handleNotify"
        />
    </div>
</template>
