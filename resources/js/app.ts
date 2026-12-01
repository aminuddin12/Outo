import { createInertiaApp, router } from '@inertiajs/vue3';
import type { ComponentPublicInstance } from 'vue';
import { initializeTheme } from '@/composables/useAppearance';
import { resolveTranslation } from '@/composables/useI18n';
import type { TranslationParams } from '@/composables/useI18n';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import CmsLayout from '@/layouts/cms/CmsLayout.vue';
import SubNavigationLayout from '@/layouts/SubNavigationLayout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import {
    initializeFrontendErrorTracker,
    reportFrontendError,
} from '@/lib/frontendErrorTracker';
import type { SharedLocalization } from '@/types';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const syncHtmlLang = (loc?: SharedLocalization): void => {
    if (typeof document === 'undefined' || !loc) {
        return;
    }

    const activeLocale = loc.uiLocalizationEnabled
        ? loc.currentLocale || loc.defaultLocale
        : loc.defaultLocale;

    if (activeLocale) {
        document.documentElement.lang = activeLocale.replaceAll('_', '-');
    }
};

router.on('navigate', (event) => {
    syncHtmlLang(event.detail.page.props.localization);
});

router.on('success', (event) => {
    syncHtmlLang(event.detail.page.props.localization);
});

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name.startsWith('public/'):
                return CmsLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('cp-settings/'):
            case name.startsWith('settings/'):
                return [AppLayout, SubNavigationLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });

        app.config.globalProperties.$t = function (
            this: ComponentPublicInstance,
            key: string,
            params?: TranslationParams,
        ): string {
            const loc = this?.$page?.props?.localization;
            const locale = loc
                ? loc.uiLocalizationEnabled
                    ? loc.currentLocale || loc.defaultLocale
                    : loc.defaultLocale
                : 'en';

            return resolveTranslation(
                key,
                locale,
                loc?.fallbackLocale || 'en',
                params,
                loc?.messages,
            );
        };

        app.config.errorHandler = (err, _instance, info) => {
            reportFrontendError({
                level: 'error',
                category: 'vue_error',
                message: err instanceof Error ? err.message : String(err),
                stack_trace: err instanceof Error ? err.stack : undefined,
                context: { info },
            });
        };
    },
    progress: {
        color: '#4B5563',
    },
});

initializeTheme();
initializeFlashToast();
initializeFrontendErrorTracker();
