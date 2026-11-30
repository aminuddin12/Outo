<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Globe } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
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
import { useI18n } from '@/composables/useI18n';
import languageButtonConfig from '@/configs/ui/language-button.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { LocalizationLocaleOption, SharedLocalization } from '@/types';

type Props = {
    mode?: 'auto' | 'public' | 'user';
    size?: keyof typeof languageButtonConfig.variants.size;
    align?: keyof typeof languageButtonConfig.variants.align;
};

const props = withDefaults(defineProps<Props>(), {
    mode: 'auto',
    size: 'compact',
    align: 'end',
});

const page = usePage();
const { t } = useI18n();
const isUpdating = ref(false);

const styles = computed(() =>
    resolveSlotClasses(languageButtonConfig, {
        size: props.size,
        align: props.align,
    }),
);

const localization = computed<SharedLocalization>(() => {
    const shared = page.props.localization;

    if (shared) {
        return shared;
    }

    return {
        currentLocale: 'en',
        contentLocale: 'en',
        defaultLocale: 'en',
        fallbackLocale: 'en',
        supportedLocales: [
            {
                code: 'en',
                name: 'English',
                native: 'English',
                regional: 'en_US',
                isDefault: true,
                isFallback: true,
                installed: true,
            },
        ],
        uiLocalizationEnabled: true,
        contentLocalizationEnabled: true,
        localizedRoutesEnabled: true,
        autoDetectLocale: true,
        availableUrls: {},
    };
});

const isAuthenticated = computed<boolean>(() => Boolean(page.props.auth?.user));

const effectiveMode = computed<'public' | 'user'>(() => {
    if (props.mode === 'auto') {
        return isAuthenticated.value ? 'user' : 'public';
    }

    return props.mode;
});

const supportedLocales = computed<LocalizationLocaleOption[]>(
    () => localization.value.supportedLocales,
);

const activeCode = computed<string>(
    () => localization.value.currentLocale || localization.value.defaultLocale,
);

const deviceLocale = computed<string>(() => {
    if (typeof navigator === 'undefined') {
        return localization.value.defaultLocale || 'en';
    }

    const preferred = navigator.languages?.[0] || navigator.language || '';
    const base = preferred.toLowerCase().split(/[-_]/)[0];

    return base || localization.value.defaultLocale || 'en';
});

const selectedModelValue = computed<string>(() => {
    if (effectiveMode.value === 'user') {
        return page.props.auth?.user?.locale ?? '__system__';
    }

    return activeCode.value;
});

const triggerLabel = computed<string>(() =>
    t('Language: :code', { code: activeCode.value.toUpperCase() }),
);

const handleLocaleChange = async (value: unknown): Promise<void> => {
    if (typeof value !== 'string' || value === '' || isUpdating.value) {
        return;
    }

    if (effectiveMode.value === 'user') {
        const nextLocale = value === '__system__' ? null : value;
        isUpdating.value = true;

        try {
            const response = await fetch('/api/v1/user/localization', {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ locale: nextLocale }),
            });

            if (response.ok) {
                const payload = (await response.json().catch(() => ({}))) as {
                    localization?: { currentLocale?: string };
                };
                const nextActiveCode =
                    nextLocale ??
                    payload.localization?.currentLocale ??
                    localization.value.defaultLocale;
                const currentSegment =
                    window.location.pathname.split('/').filter(Boolean)[0] ??
                    '';
                const isPrefixedPublicPath = supportedLocales.value.some(
                    (item) => item.code === currentSegment,
                );
                const localizedUrl =
                    localization.value.availableUrls[nextActiveCode];

                if (
                    isPrefixedPublicPath &&
                    localization.value.localizedRoutesEnabled &&
                    localizedUrl
                ) {
                    router.visit(localizedUrl, { preserveScroll: true });

                    return;
                }

                router.reload();
            }
        } finally {
            isUpdating.value = false;
        }

        return;
    }

    const localizedUrl = localization.value.availableUrls[value];
    if (localization.value.localizedRoutesEnabled && localizedUrl) {
        router.visit(localizedUrl, { preserveScroll: true });

        return;
    }

    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('lang', value);
    router.visit(`${currentUrl.pathname}${currentUrl.search}`, {
        preserveScroll: true,
    });
};
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                :disabled="isUpdating"
                :class="styles.trigger"
                :aria-label="triggerLabel"
                data-test="language-dropdown-trigger"
            >
                <Globe :class="styles.icon" />
                <span :class="styles.code">{{ activeCode }}</span>
                <span :class="styles.srOnly">{{ triggerLabel }}</span>
            </Button>
        </DropdownMenuTrigger>

        <DropdownMenuContent :align="props.align" :class="styles.content">
            <DropdownMenuLabel>{{ t('Language') }}</DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuRadioGroup
                :model-value="selectedModelValue"
                @update:model-value="handleLocaleChange"
            >
                <DropdownMenuRadioItem
                    v-if="effectiveMode === 'user'"
                    value="__system__"
                    :class="styles.item"
                >
                    <div :class="styles.itemLabelWrap">
                        <span :class="styles.itemNative">
                            {{ t('Device Default') }}
                        </span>
                        <span :class="styles.itemEnglish">
                            {{
                                t('Auto (:locale)', {
                                    locale: deviceLocale.toUpperCase(),
                                })
                            }}
                        </span>
                    </div>
                </DropdownMenuRadioItem>

                <DropdownMenuRadioItem
                    v-for="locale in supportedLocales"
                    :key="locale.code"
                    :value="locale.code"
                    :class="styles.item"
                >
                    <div :class="styles.itemLabelWrap">
                        <span :class="styles.itemNative">{{
                            locale.native
                        }}</span>
                        <span :class="styles.itemEnglish">{{
                            locale.name
                        }}</span>
                    </div>
                    <Badge
                        v-if="locale.isDefault"
                        variant="outline"
                        :class="styles.itemBadge"
                    >
                        {{ locale.code }}
                    </Badge>
                </DropdownMenuRadioItem>
            </DropdownMenuRadioGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
