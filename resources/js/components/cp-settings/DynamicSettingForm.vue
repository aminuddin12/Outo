<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/composables/useI18n';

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

// Tabs berdasarkan groups
const activeGroup = ref<string>(props.groups[0]?.key ?? '');

const formState = reactive<Record<string, any>>({});
const isSubmitting = ref<boolean>(false);

// Initialize form values
props.settings.forEach((s) => {
    if (s.type === 'checkbox') {
        formState[s.key] = s.value === '1' || s.value === true;
    } else {
        formState[s.key] = s.value ?? '';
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
        formState,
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
    <div class="space-y-6">
        <div v-if="category" class="flex items-center justify-between gap-2">
            <Heading
                variant="small"
                :title="t(category.title)"
                :description="t('Kelola pengaturan sistem secara terpusat')"
            />
        </div>

        <!-- Groups Tabs Navigation -->
        <nav
            v-if="groups.length > 1"
            class="overflow-x-auto border-b border-border whitespace-nowrap"
            role="tablist"
        >
            <button
                v-for="grp in groups"
                :key="grp.key"
                type="button"
                role="tab"
                :aria-selected="activeGroup === grp.key"
                class="inline-block px-4 py-2.5 text-sm font-medium transition-colors border-b-2"
                :class="
                    activeGroup === grp.key
                        ? 'border-primary text-primary'
                        : 'border-transparent text-muted-foreground hover:text-foreground hover:bg-muted/50'
                "
                @click="activeGroup = grp.key"
            >
                {{ t(grp.label) }}
            </button>
        </nav>

        <form @submit.prevent="submitForm" class="space-y-6">
            <Card>
                <CardHeader>
                    <CardTitle>{{ groups.find((g) => g.key === activeGroup)?.label ?? t('Pengaturan') }}</CardTitle>
                    <CardDescription>{{ t('Sesuaikan parameter di bawah ini sesuai kebutuhan aplikasi.') }}</CardDescription>
                </CardHeader>
                <CardContent class="space-y-5">
                    <div
                        v-for="setting in filteredSettings"
                        :key="setting.key"
                        class="space-y-2"
                    >
                        <div class="flex items-center justify-between">
                            <Label :for="setting.key" class="font-medium">
                                {{ t(setting.label) }}
                            </Label>
                            <Badge v-if="setting.has_env_override" variant="secondary" class="text-xs">
                                {{ t('Di-override oleh .env') }} ({{ setting.env_key }})
                            </Badge>
                        </div>

                        <!-- Type Checkbox -->
                        <div v-if="setting.type === 'checkbox'" class="flex items-center gap-3 pt-1">
                            <input
                                :id="setting.key"
                                v-model="formState[setting.key]"
                                type="checkbox"
                                :disabled="setting.has_env_override"
                                class="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                            />
                            <span class="text-sm text-muted-foreground">
                                {{ formState[setting.key] ? t('Aktif / Ya') : t('Nonaktif / Tidak') }}
                            </span>
                        </div>

                        <!-- Type Textarea -->
                        <textarea
                            v-else-if="setting.type === 'textarea'"
                            :id="setting.key"
                            v-model="formState[setting.key]"
                            :disabled="setting.has_env_override"
                            rows="4"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        ></textarea>

                        <!-- Type Select -->
                        <select
                            v-else-if="setting.type === 'select'"
                            :id="setting.key"
                            v-model="formState[setting.key]"
                            :disabled="setting.has_env_override"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            <option
                                v-for="(optLabel, optVal) in setting.options"
                                :key="optVal"
                                :value="optVal"
                            >
                                {{ optLabel }}
                            </option>
                        </select>

                        <!-- Input standar (text, number, email, url) -->
                        <Input
                            v-else
                            :id="setting.key"
                            v-model="formState[setting.key]"
                            :type="setting.type"
                            :disabled="setting.has_env_override"
                        />

                        <p v-if="setting.is_encrypted" class="text-xs text-muted-foreground italic">
                            {{ t('Nilai ini tersimpan terenkripsi di database.') }}
                        </p>
                    </div>

                    <div v-if="filteredSettings.length === 0" class="py-6 text-center text-sm text-muted-foreground">
                        {{ t('Tidak ada pengaturan dalam kelompok ini.') }}
                    </div>
                </CardContent>
            </Card>

            <div class="flex justify-end gap-3">
                <Button type="submit" :disabled="isSubmitting">
                    {{ isSubmitting ? t('Menyimpan...') : t('Simpan Perubahan') }}
                </Button>
            </div>
        </form>
    </div>
</template>
