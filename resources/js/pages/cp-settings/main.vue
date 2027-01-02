<script setup lang="ts">
import {
    Head,
    Link,
    resetLayoutProps,
    setLayoutProps,
    usePage,
} from '@inertiajs/vue3';
import { computed, onBeforeUnmount, watchEffect } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import workspaceConfig from '@/configs/cp-settings/workspace.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import { cpSettingModuleMetadata } from '@/pages/cp-settings';
import { cpSettingModules } from '@/pages/cp-settings';
import type { CompanyPageOption, CompanyProfileData } from '@/types';

const props = withDefaults(defineProps<{ // PERBAIKAN: withDefaults untuk nilai default yang aman
    module: string;
    companyProfile?: CompanyProfileData;
    category?: unknown;
    options?: unknown;
    settings?: unknown;
    pages?: unknown[];
    locales?: string[];
    blockedIps?: unknown[];
    stats?: unknown;
    catalog?: unknown;
    availableLocales?: unknown[];
    baseUrl?: string;
    platformAccess?: unknown;
    groups?: unknown[];
    diagnostics?: unknown;
    configs?: unknown;
    adSlotsEnabled?: boolean;
    slots?: unknown[];
}>(), {
    module: 'company-profile',
});

const page = usePage();
const { t } = useI18n();

// PERBAIKAN: Impor styles config; gunakan density & surface default
const styles = computed(() =>
    resolveSlotClasses(workspaceConfig, {
        density: 'comfortable',
        surface: 'elevated',
    }),
);

const activeModule = computed(() => {
    const slug = props.module;
    return cpSettingModules[slug] ?? cpSettingModules.appearance;
});

const moduleMeta = computed(() => {
    const meta =
        cpSettingModuleMetadata[props.module] ??
        cpSettingModuleMetadata.appearance;
    return meta;
});

const activeLayoutProps = computed(() => {
    const base = {
        companyProfile: props.companyProfile,
        settings: props.settings,
        pages: props.pages,
        locales: props.locales,
    };

    switch (props.module) {
        case 'company-profile':
            return {
                companyProfile: props.companyProfile,
                category: props.category,
                groups: props.groups,
                settings: props.settings,
                options: props.options,
                pages: props.pages as CompanyPageOption[] | undefined,
            };
        case 'appearance':
            return {
                category: props.category,
                groups: props.groups,
                settings: props.settings,
                pages: props.pages,
            };
        case 'security':
            return {
                ...base,
                blockedIps: props.blockedIps,
                stats: props.stats,
            };
        case 'api':
            return {
                ...base,
                baseUrl: props.baseUrl,
                platformAccess: props.platformAccess,
                groups: props.groups,
            };
        case 'language':
            return {
                ...base,
                catalog: props.catalog,
                availableLocales: props.availableLocales,
            };
        case 'developer':
            return {
                ...base,
                diagnostics: props.diagnostics,
            };
        case 'third-party':
            return {
                ...base,
                settings: props.settings,
            };
        case 'ads-slot':
            return {
                ...base,
                adSlotsEnabled: props.adSlotsEnabled,
                slots: props.slots,
            };
        case 'cms-layout':
            return {
                ...base,
                configs: props.configs,
            };
        default:
            return base;
    }
});

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: t('Control Panel'), href: '/main/pages' },
            { title: t('Settings'), href: '/cp-settings' },
            { title: t(moduleMeta.value.title) },
        ],
    });
});

onBeforeUnmount(() => {
    resetLayoutProps();
});
</script>

<template>
    <Head :title="`Settings - ${t(moduleMeta.title)}`" />

    <div :class="styles.root">
        <header :class="styles.headerBar">
            <div :class="styles.headerMeta">
                <div :class="styles.headerTitleRow">
                    <h1 :class="styles.headerTitle">
                        {{ t(moduleMeta.title) }}
                    </h1>
                </div>
                <p :class="styles.headerDescription">
                    {{ t(moduleMeta.description ?? '') }}
                </p>
            </div>

            <div :class="styles.headerActions">
                <Link :href="`/cp-settings`">
                    <Button variant="outline" size="sm">
                        {{ t('Back to Settings') }}
                    </Button>
                </Link>
            </div>
        </header>

        <div :class="styles.panelCard">
            <div :class="styles.panelBody">
                <component :is="activeModule" v-bind="activeLayoutProps" />
            </div>
        </div>
    </div>
</template>
