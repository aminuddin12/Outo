<script setup lang="ts">
import { Head, resetLayoutProps, setLayoutProps } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, watchEffect } from 'vue';
import PlaceholderPattern from '@/components/PlaceholderPattern.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import wireframeConfig from '@/configs/cms/wireframe.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { CmsModuleData } from '@/types';

type Props = {
    module: CmsModuleData;
    density?: keyof typeof wireframeConfig.variants.density;
    surface?: keyof typeof wireframeConfig.variants.surface;
};

const props = withDefaults(defineProps<Props>(), {
    density: 'default',
    surface: 'wireframe',
});

const styles = computed(() =>
    resolveSlotClasses(wireframeConfig, {
        density: props.density,
        surface: props.surface,
    }),
);

const columnCountStyle = computed(() => ({
    gridTemplateColumns: `repeat(${Math.max(props.module.workspace.columns.length, 1)}, minmax(0, 1fr))`,
}));

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            {
                title: 'Content Management Service',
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
    <Head :title="module.title" />

    <div :class="styles.root">
        <div :class="styles.headerBar">
            <div :class="styles.headerMeta">
                <h1 :class="styles.headerTitle">{{ module.title }}</h1>
                <p :class="styles.headerDescription">
                    {{ module.description }}
                </p>
            </div>
            <div :class="styles.headerActions">
                <Badge variant="outline">Wireframe</Badge>
                <Button type="button" variant="outline" disabled>
                    {{ module.primaryActionLabel }}
                </Button>
            </div>
        </div>

        <div :class="styles.summaryGrid">
            <div
                v-for="card in module.summaryCards"
                :key="card.title"
                :class="styles.summaryCard"
            >
                <PlaceholderPattern />
                <div :class="styles.summaryOverlay">
                    <div :class="styles.summaryTop">
                        <h2 :class="styles.summaryTitle">{{ card.title }}</h2>
                        <Badge variant="secondary">{{ card.badge }}</Badge>
                    </div>
                    <p :class="styles.summarySubtitle">{{ card.subtitle }}</p>
                    <div :class="styles.summaryWireframeBars">
                        <Skeleton :class="styles.summaryBarPrimary" />
                        <Skeleton :class="styles.summaryBarSecondary" />
                    </div>
                </div>
            </div>
        </div>

        <div :class="styles.workspaceFrame">
            <PlaceholderPattern />
            <div :class="styles.workspaceOverlay">
                <div :class="styles.workspaceHeader">
                    <div>
                        <h2 :class="styles.workspaceTitle">
                            {{ module.workspace.title }}
                        </h2>
                        <p :class="styles.workspaceDescription">
                            {{ module.workspace.description }}
                        </p>
                    </div>
                    <Badge variant="secondary">
                        {{ module.workspace.layoutType }}
                    </Badge>
                </div>

                <template v-if="module.workspace.layoutType === 'table'">
                    <div
                        :class="styles.workspaceColumns"
                        :style="columnCountStyle"
                    >
                        <span
                            v-for="column in module.workspace.columns"
                            :key="column"
                            :class="styles.workspaceColumnLabel"
                        >
                            {{ column }}
                        </span>
                    </div>
                    <div :class="styles.workspaceRows">
                        <div
                            v-for="rowIndex in module.workspace.rowCount"
                            :key="rowIndex"
                            :class="styles.workspaceRow"
                            :style="columnCountStyle"
                        >
                            <Skeleton
                                v-for="column in module.workspace.columns"
                                :key="`${rowIndex}-${column}`"
                                :class="styles.skeletonCell"
                            />
                        </div>
                    </div>
                </template>

                <template v-else-if="module.workspace.layoutType === 'blocks'">
                    <div :class="styles.workspaceBlockList">
                        <div
                            v-for="blockName in module.workspace.columns"
                            :key="blockName"
                            :class="styles.workspaceBlockItem"
                        >
                            <span :class="styles.workspaceColumnLabel">
                                {{ blockName }}
                            </span>
                            <Skeleton :class="styles.skeletonTitle" />
                            <Skeleton :class="styles.skeletonSub" />
                        </div>
                    </div>
                </template>

                <template v-else>
                    <div :class="styles.workspaceGrid">
                        <div
                            v-for="itemIndex in module.workspace.rowCount"
                            :key="itemIndex"
                            :class="styles.workspaceGridItem"
                        >
                            <Skeleton :class="styles.workspaceMediaThumb" />
                            <Skeleton :class="styles.skeletonTitle" />
                            <Skeleton :class="styles.skeletonSub" />
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
