<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import workspaceConfig from '@/configs/cp-settings/workspace.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import { cn } from '@/lib/utils';

const styles = computed(() => resolveSlotClasses(workspaceConfig, {}));

type SettingItem = {
    id: number;
    key: string;
    label: string;
    type: string;
    group: string;
    value: string | boolean | number;
    options?: Record<string, string> | null;
    env_key?: string;
    has_env_override?: boolean;
    is_encrypted?: boolean;
};

type GroupItem = {
    key: string;
    label: string;
};

type CategoryItem = {
    id: number;
    title: string;
    machine_name: string;
    icon?: string;
};

type Props = {
    category?: CategoryItem | null;
    groups?: GroupItem[];
    settings?: SettingItem[];
};

const props = withDefaults(defineProps<Props>(), {
    category: null,
    groups: () => [],
    settings: () => [],
});

const { t } = useI18n();

const activeGroup = ref<string>(props.groups[0]?.key ?? '');

type FormState = Record<string, string | number | boolean>;

const formState = ref<FormState>({});
const isSubmitting = ref<boolean>(false);

props.settings.forEach((s) => {
    if (s.type === 'checkbox') {
        formState.value[s.key] = s.value === '1' || s.value === true;
    } else {
        formState.value[s.key] = s.value ?? '';
    }
});

const filteredSettings = computed(() => {
    if (!activeGroup.value) return props.settings;
    return props.settings.filter((s) => s.group === activeGroup.value);
});

const submitForm = (): void => {
    if (!props.category) return;
    isSubmitting.value = true;

    const sectionSlug = props.category.machine_name.replace(/_/g, '-');

    router.patch(
        `/cp-settings/${sectionSlug}`,
        formState.value,
        {
            preserveScroll: true,
            onFinish: () => {
                isSubmitting.value = false;
            },
        }
    );
};
</script>

<template>
    <div :class="styles.root">
        <div v-if="category" class="space-y-0.5 mb-6">
            <h2 class="text-xl font-semibold tracking-tight text-foreground">
                {{ t(category.title) }}
            </h2>
            <p class="text-sm text-muted-foreground">
                {{ t('System settings management.') }}
            </p>
        </div>

        <nav
            v-if="groups.length > 1"
            :class="styles.tabBar"
            role="tablist"
        >
            <button
                v-for="grp in groups"
                :key="grp.key"
                type="button"
                role="tab"
                :aria-selected="activeGroup === grp.key"
                :class="cn(
                    styles.tabButton,
                    activeGroup === grp.key
                        ? styles.tabButtonActive
                        : styles.tabButtonInactive
                )"
                @click="activeGroup = grp.key"
            >
                {{ t(grp.label) }}
            </button>
        </nav>

        <form @submit.prevent="submitForm" class="space-y-6">
            <Card :class="styles.panelCard">
                <CardHeader :class="styles.panelHeader">
                    <div :class="styles.panelTitleWrap">
                        <CardTitle :class="styles.panelTitle">
                            {{ groups.find((g) => g.key === activeGroup)?.label ?? t('Settings') }}
                        </CardTitle>
                        <CardDescription :class="styles.panelDescription">
                            {{ t('Adjust the parameters below according to application requirements.') }}
                        </CardDescription>
                    </div>
                </CardHeader>
                <CardContent :class="styles.panelBody" class="space-y-5">
                    <div
                        v-for="setting in filteredSettings"
                        :key="setting.key"
                        :class="styles.formField"
                    >
                        <div class="flex items-center justify-between">
                            <Label :for="setting.key" class="font-medium text-foreground">
                                {{ t(setting.label) }}
                            </Label>
                            <Badge v-if="setting.has_env_override" variant="secondary" class="text-xs">
                                {{ t('Overridden by .env') }} ({{ setting.env_key }})
                            </Badge>
                        </div>

                        <!-- Type Checkbox -->
                        <div v-if="setting.type === 'checkbox'" :class="styles.switchRow">
                            <Label :for="setting.key" class="flex-1 text-sm font-normal cursor-pointer">
                                {{ formState[setting.key] ? t('Active / Yes') : t('Inactive / No') }}
                            </Label>
                            <Checkbox
                                :id="setting.key"
                                v-model:checked="formState[setting.key]"
                                :disabled="setting.has_env_override"
                            />
                        </div>

                        <!-- Type Textarea -->
                        <textarea
                            v-else-if="setting.type === 'textarea'"
                            :id="setting.key"
                            v-model="formState[setting.key]"
                            :disabled="setting.has_env_override"
                            :class="styles.textarea"
                        />

                        <!-- Type Select -->
                        <Select
                            v-else-if="setting.type === 'select'"
                            :model-value="String(formState[setting.key])"
                            @update:model-value="formState[setting.key] = $event"
                            :disabled="setting.has_env_override"
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="(optLabel, optVal) in setting.options"
                                    :key="optVal"
                                    :value="String(optVal)"
                                >
                                    {{ optLabel }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <!-- Input standar -->
                        <Input
                            v-else
                            :id="setting.key"
                            v-model="formState[setting.key]"
                            :type="setting.type"
                            :disabled="setting.has_env_override"
                        />

                        <p v-if="setting.is_encrypted" class="text-xs text-muted-foreground italic">
                            {{ t('This value is stored encrypted in the database.') }}
                        </p>
                    </div>

                    <div v-if="filteredSettings.length === 0" :class="styles.emptyBox">
                        {{ t('No settings in this group.') }}
                    </div>
                </CardContent>
            </Card>

            <div class="flex justify-end gap-3">
                <Button type="submit" :disabled="isSubmitting">
                    {{ isSubmitting ? t('Saving...') : t('Save Changes') }}
                </Button>
            </div>
        </form>
    </div>
</template>
