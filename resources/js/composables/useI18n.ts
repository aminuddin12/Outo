import { usePage } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

export type TranslationParams = Record<string, string | number>;

export function resolveTranslation(
    key: string,
    _locale = 'en',
    _fallbackLocale = 'en',
    params?: TranslationParams,
    serverMessages?: Record<string, string>,
): string {
    let resolved = serverMessages?.[key] ?? key;

    if (params) {
        for (const [paramKey, paramValue] of Object.entries(params)) {
            resolved = resolved.replaceAll(`:${paramKey}`, String(paramValue));
            resolved = resolved.replaceAll(`{${paramKey}}`, String(paramValue));
        }
    }

    return resolved;
}

export function useI18n() {
    const page = usePage();

    const locale = computed<string>(() => {
        const loc = page.props.localization;
        if (!loc) {
            return 'en';
        }

        if (!loc.uiLocalizationEnabled) {
            return loc.defaultLocale || 'en';
        }

        return loc.currentLocale || loc.defaultLocale || 'en';
    });

    watch(
        locale,
        (nextLocale) => {
            if (typeof document !== 'undefined' && nextLocale) {
                document.documentElement.lang = nextLocale.replaceAll('_', '-');
            }
        },
        { immediate: true },
    );

    const fallbackLocale = computed<string>(
        () => page.props.localization?.fallbackLocale || 'en',
    );

    const serverMessages = computed<Record<string, string> | undefined>(
        () => page.props.localization?.messages,
    );

    const t = (key: string, params?: TranslationParams): string =>
        resolveTranslation(
            key,
            locale.value,
            fallbackLocale.value,
            params,
            serverMessages.value,
        );

    return {
        locale,
        t,
    };
}
