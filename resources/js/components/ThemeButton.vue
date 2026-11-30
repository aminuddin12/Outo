<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useAppearance } from '@/composables/useAppearance';
import { useI18n } from '@/composables/useI18n';
import themeButtonConfig from '@/configs/ui/theme-button.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { Appearance } from '@/types';

type Props = {
    size?: keyof typeof themeButtonConfig.variants.size;
    align?: keyof typeof themeButtonConfig.variants.align;
};

type ThemeOption = {
    value: Appearance;
    label: string;
    icon: Component;
};

const props = withDefaults(defineProps<Props>(), {
    size: 'icon',
    align: 'end',
});

const styles = computed(() =>
    resolveSlotClasses(themeButtonConfig, {
        size: props.size,
        align: props.align,
    }),
);

const { appearance, resolvedAppearance, updateAppearance } = useAppearance();
const { t } = useI18n();

const themeOptions = computed<ThemeOption[]>(() => [
    { value: 'light', label: t('Light'), icon: Sun },
    { value: 'dark', label: t('Dark'), icon: Moon },
    { value: 'system', label: t('System'), icon: Monitor },
]);

const triggerIcon = computed<Component>(() =>
    resolvedAppearance.value === 'dark' ? Moon : Sun,
);

const triggerLabel = computed<string>(() => {
    const active = themeOptions.value.find(
        (option) => option.value === appearance.value,
    );

    return active
        ? t('Theme: :label', { label: active.label })
        : t('Toggle theme');
});

const handleThemeChange = (value: unknown): void => {
    if (value === 'light' || value === 'dark' || value === 'system') {
        updateAppearance(value);
    }
};
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                :class="styles.trigger"
                :aria-label="triggerLabel"
                data-test="theme-dropdown-trigger"
            >
                <component :is="triggerIcon" :class="styles.icon" />
                <span :class="styles.srOnly">{{ triggerLabel }}</span>
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent :align="props.align" :class="styles.content">
            <DropdownMenuLabel>{{ t('Appearance') }}</DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuRadioGroup
                :model-value="appearance"
                @update:model-value="handleThemeChange"
            >
                <DropdownMenuRadioItem
                    v-for="option in themeOptions"
                    :key="option.value"
                    :value="option.value"
                    :class="styles.item"
                >
                    <component :is="option.icon" :class="styles.itemIcon" />
                    <span>{{ option.label }}</span>
                </DropdownMenuRadioItem>
            </DropdownMenuRadioGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
