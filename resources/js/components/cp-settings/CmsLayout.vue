<script setup lang="ts">
import { Head, resetLayoutProps, setLayoutProps } from '@inertiajs/vue3';
import { Save, ShieldCheck } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watchEffect } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import workspaceConfig from '@/configs/cms/workspace.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { CmsLayoutConfigData } from '@/types';

type Props = {
    configs: CmsLayoutConfigData[];
};

const props = defineProps<Props>();

const { t } = useI18n();
const styles = computed(() => resolveSlotClasses(workspaceConfig));

const items = ref<CmsLayoutConfigData[]>(
    props.configs.map((item) => ({ ...item })),
);
const savingModule = ref<string | null>(null);
const banner = ref<{ tone: 'success' | 'error'; message: string } | null>(null);

const saveModuleConfig = async (config: CmsLayoutConfigData): Promise<void> => {
    savingModule.value = config.module_key;
    banner.value = null;

    try {
        const response = await fetch(
            `/api/v1/system/cms-layout/${config.module_key}`,
            {
                method: 'PUT',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    kpi_columns_mobile: config.kpi_columns_mobile,
                    kpi_columns_desktop: config.kpi_columns_desktop,
                    density: config.density,
                    surface_variant: config.surface_variant,
                    show_tabs: config.show_tabs,
                    default_view_mode: config.default_view_mode,
                    public_rhythm: config.public_rhythm,
                }),
            },
        );

        const json = (await response.json().catch(() => ({}))) as {
            data?: CmsLayoutConfigData;
            message?: string;
        };

        if (!response.ok || !json.data) {
            banner.value = {
                tone: 'error',
                message:
                    json.message ?? t('Unable to update CMS layout config.'),
            };

            return;
        }

        items.value = items.value.map((row) =>
            row.module_key === json.data?.module_key ? json.data : row,
        );
        banner.value = {
            tone: 'success',
            message: t('Saved layout configuration for CMS /:module.', {
                module: config.module_key,
            }),
        };
    } catch {
        banner.value = {
            tone: 'error',
            message: t('Network error updating CMS layout config.'),
        };
    } finally {
        savingModule.value = null;
    }
};

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Site Configuration', href: '/cp-settings' },
            { title: 'CMS Layout', href: '/cp-settings/cms-layout' },
        ],
    });
});

onBeforeUnmount(() => {
    resetLayoutProps();
});
</script>

<template>
    <Head :title="t('CMS Layout Configuration')" />

    <div :class="styles.root">
        <div :class="styles.headerBar">
            <div :class="styles.headerMeta">
                <div :class="styles.headerTitleRow">
                    <h1 :class="styles.headerTitle">
                        {{ t('CMS Layout Configuration') }}
                    </h1>
                    <Badge variant="default">
                        <ShieldCheck :class="styles.iconXs" />
                        <span>{{ t('Superadmin Only') }}</span>
                    </Badge>
                </div>
                <p :class="styles.headerDescription">
                    {{
                        t(
                            'Configure workspace layout density, KPI card grid behavior, horizontal tabs visibility, and public page rhythm from one protected Superadmin route outside /cms.',
                        )
                    }}
                </p>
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

        <div :class="styles.gridCards">
            <div
                v-for="config in items"
                :key="config.module_key"
                :class="styles.panelCard"
            >
                <div :class="styles.panelHeader">
                    <div :class="styles.panelTitleWrap">
                        <h2 :class="styles.panelTitle">
                            /cms/{{ config.module_key }}
                        </h2>
                        <p :class="styles.panelDescription">
                            {{
                                t(
                                    'Global layout rules applied for all CMS users.',
                                )
                            }}
                        </p>
                    </div>
                    <Badge variant="outline">{{
                        config.default_view_mode
                    }}</Badge>
                </div>

                <div :class="styles.panelBody">
                    <div :class="styles.dialogForm">
                        <div :class="styles.formGrid">
                            <div :class="styles.formField">
                                <Label>{{ t('Density') }}</Label>
                                <Select v-model="config.density">
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="compact">
                                            {{ t('Compact') }}
                                        </SelectItem>
                                        <SelectItem value="comfortable">
                                            {{ t('Comfortable') }}
                                        </SelectItem>
                                        <SelectItem value="spacious">
                                            {{ t('Spacious') }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div :class="styles.formField">
                                <Label>{{ t('Surface Style') }}</Label>
                                <Select v-model="config.surface_variant">
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="default">
                                            {{ t('Default') }}
                                        </SelectItem>
                                        <SelectItem value="elevated">
                                            {{ t('Elevated') }}
                                        </SelectItem>
                                        <SelectItem value="muted">
                                            {{ t('Muted') }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div :class="styles.formField">
                                <Label>{{ t('View Mode') }}</Label>
                                <Select v-model="config.default_view_mode">
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="table">
                                            {{ t('Table') }}
                                        </SelectItem>
                                        <SelectItem value="builder">
                                            {{ t('Builder') }}
                                        </SelectItem>
                                        <SelectItem value="grid">
                                            {{ t('Grid') }}
                                        </SelectItem>
                                        <SelectItem value="cards">
                                            {{ t('Cards') }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div :class="styles.formField">
                                <Label>{{ t('Public Section Rhythm') }}</Label>
                                <Select v-model="config.public_rhythm">
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="compact">
                                            {{ t('Compact') }}
                                        </SelectItem>
                                        <SelectItem value="default">
                                            {{ t('Default') }}
                                        </SelectItem>
                                        <SelectItem value="spacious">
                                            {{ t('Spacious') }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div :class="styles.switchRow">
                            <div>
                                <p :class="styles.rowTitle">
                                    {{ t('Show Horizontal Tabs') }}
                                </p>
                                <p :class="styles.rowSub">
                                    {{
                                        t(
                                            'Display tab bar above module content.',
                                        )
                                    }}
                                </p>
                            </div>
                            <Checkbox
                                :model-value="config.show_tabs"
                                @update:model-value="
                                    (val) => (config.show_tabs = Boolean(val))
                                "
                            />
                        </div>

                        <Button
                            type="button"
                            size="sm"
                            :disabled="savingModule === config.module_key"
                            @click="saveModuleConfig(config)"
                        >
                            <Save :class="styles.iconXs" />
                            <span>{{
                                savingModule === config.module_key
                                    ? t('Saving...')
                                    : t('Save :name', {
                                          name: config.module_key,
                                      })
                            }}</span>
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
