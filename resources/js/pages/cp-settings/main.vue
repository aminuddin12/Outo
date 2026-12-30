<script setup lang="ts">
import {
    Head,
    Link,
    resetLayoutProps,
    setLayoutProps,
    usePage,
} from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watchEffect } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import { cpSettingModuleMetadata } from '@/pages/cp-settings';
import { cpSettingModules } from '@/pages/cp-settings';
import type { CompanyProfileData } from '@/types';

type Props = {
    module: string;
    companyProfile?: CompanyProfileData;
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
};

const props = defineProps<Props>();

const page = usePage();
const { t } = useI18n();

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
    <Head :title="`Settings - ${t(moduleMeta.value.title)}`" />

    <div class="cp-settings-wrapper">
        <header class="cp-settings-header">
            <div class="cp-settings-header-content">
                <div class="cp-settings-header-text">
                    <h1 class="cp-settings-title">{{ t(moduleMeta.value.title) }}</h1>
                    <p v-if="moduleMeta.value.description" class="cp-settings-subtitle">
                        {{ t(moduleMeta.value.description) }}
                    </p>
                </div>

                <div class="cp-settings-actions">
                    <Link :href="`/cp-settings`">
                        <Button variant="outline" size="sm">
                            {{ t('Back to Settings') }}
                        </Button>
                    </Link>
                </div>
            </div>
        </header>

        <main class="cp-settings-content">
            <component
                :is="activeModule"
                v-bind="activeLayoutProps"
                :company-profile="props.companyProfile"
                :settings="props.settings"
                :pages="props.pages"
                :locales="props.locales"
                :blocked-ips="props.blockedIps"
                :stats="props.stats"
                :catalog="props.catalog"
                :available-locales="props.availableLocales"
                :base-url="props.baseUrl"
                :platform-access="props.platformAccess"
                :groups="props.groups"
                :diagnostics="props.diagnostics"
                :configs="props.configs"
                :ad-slots-enabled="props.adSlotsEnabled"
                :slots="props.slots"
            />
        </main>
    </div>
</template>

<style scoped>
.cp-settings-wrapper {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    max-width: 100%;
    width: 100%;
    padding-block: 1rem;
}

.cp-settings-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.25rem 1.5rem;
    background: var(--color-card-background, #ffffff);
    border: 1px solid var(--color-border, #e5e7eb);
    border-radius: 0.75rem;
    box-shadow: var(--shadow-sm, 0 1px 2px 0 rgb(0 0 0 / 0.05));
}

.cp-settings-header-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex: 1;
}

.cp-settings-header-text {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.cp-settings-title {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 700;
    line-height: 1.75rem;
    color: var(--color-foreground, #111827);
}

.cp-settings-subtitle {
    margin: 0;
    font-size: 0.875rem;
    line-height: 1.25rem;
    color: var(--color-muted-foreground, #6b7280);
}

.cp-settings-actions {
    display: flex;
    gap: 0.5rem;
}

.cp-settings-content {
    flex: 1;
}
</style>
