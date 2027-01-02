<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useI18n } from '@/composables/useI18n';
import { useSiteConfigApi } from '@/composables/useSiteConfigApi';
import siteConfig from '@/configs/settings/site-config.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { LocalizationLocaleOption } from '@/types';

type AvailableLocale = {
    code: string;
    name: string;
    native: string;
    installed: boolean;
};

type Props = {
    settings: {
        default_locale: string;
        fallback_locale: string;
        supported_locales: string[];
        ui_localization_enabled: boolean;
        content_localization_enabled: boolean;
        localized_routes_enabled: boolean;
        hide_default_locale_in_url: boolean;
        auto_detect_locale: boolean;
        auto_redirect_localized_route: boolean;
    };
    catalog: LocalizationLocaleOption[];
    availableLocales: AvailableLocale[];
    density?: keyof typeof siteConfig.variants.density;
};

const props = withDefaults(defineProps<Props>(), {
    density: 'comfortable',
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Language',
                href: '/cp-settings/language',
            },
        ],
    },
});

const styles = computed(() =>
    resolveSlotClasses(siteConfig, {
        density: props.density,
    }),
);

const { t } = useI18n();
const { isSaving, statusMessage, errorMessage, request } = useSiteConfigApi();

const newLocaleCode = ref('');

const form = reactive({
    default_locale: props.settings.default_locale,
    fallback_locale: props.settings.fallback_locale,
    supported_locales: [...props.settings.supported_locales],
    ui_localization_enabled: props.settings.ui_localization_enabled,
    content_localization_enabled: props.settings.content_localization_enabled,
    localized_routes_enabled: props.settings.localized_routes_enabled,
    hide_default_locale_in_url: props.settings.hide_default_locale_in_url,
    auto_detect_locale: props.settings.auto_detect_locale,
    auto_redirect_localized_route: props.settings.auto_redirect_localized_route,
});

const addSupportedLocale = (): void => {
    const code = newLocaleCode.value.trim();

    if (!code || form.supported_locales.includes(code)) {
        return;
    }

    form.supported_locales.push(code);
    newLocaleCode.value = '';
};

const removeSupportedLocale = (code: string): void => {
    if (code === form.default_locale || form.supported_locales.length <= 1) {
        return;
    }

    form.supported_locales = form.supported_locales.filter(
        (item) => item !== code,
    );
};

const handleSave = async (): Promise<void> => {
    await request(
        '/api/v1/system/localization',
        'PATCH',
        { ...form },
        t('System language settings saved.'),
    );
};

const handleSyncLangPacks = async (): Promise<void> => {
    await request(
        '/api/v1/system/localization/sync-lang',
        'POST',
        { locales: form.supported_locales },
        t('Laravel Lang packs synchronized.'),
    );
};
</script>

<template>
    <Head :title="$t('Language - Site Configuration')" />

    <h1 :class="styles.srOnly">
        {{ $t('Language and Localization Settings') }}
    </h1>

    <div :class="styles.page">
        <div class="space-y-0.5">
            <h2 class="text-base font-semibold text-foreground">
                {{ $t('Language & Localization') }}
            </h2>
            <p class="text-xs text-muted-foreground">
                {{
                    $t(
                        'Configure system default language, UI localization, content translation, localized routes, and visitor auto-detection',
                    )
                }}
            </p>
        </div>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{ $t('Default & Supported Languages') }}</CardTitle>
                <CardDescription>
                    {{
                        $t(
                            'Manage system default locale and enable languages backed by Laravel Lang, Spatie Translatable, and Laravel Localization.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent :class="styles.cardBody">
                <div :class="styles.gridTwo">
                    <div :class="styles.field">
                        <Label for="default_locale">{{
                            $t('System Default Language')
                        }}</Label>
                        <Select v-model="form.default_locale">
                            <SelectTrigger id="default_locale">
                                <SelectValue
                                    :placeholder="$t('Default locale')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="code in form.supported_locales"
                                    :key="code"
                                    :value="code"
                                >
                                    {{ code.toUpperCase() }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.field">
                        <Label for="fallback_locale">{{
                            $t('Fallback Language')
                        }}</Label>
                        <Select v-model="form.fallback_locale">
                            <SelectTrigger id="fallback_locale">
                                <SelectValue
                                    :placeholder="$t('Fallback locale')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="code in form.supported_locales"
                                    :key="code"
                                    :value="code"
                                >
                                    {{ code.toUpperCase() }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <div :class="styles.field">
                    <Label>{{ $t('Active Languages') }}</Label>
                    <div :class="styles.actionsRow">
                        <Badge
                            v-for="code in form.supported_locales"
                            :key="code"
                            variant="secondary"
                        >
                            <span>{{ code }}</span>
                            <Button
                                v-if="code !== form.default_locale"
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="removeSupportedLocale(code)"
                            >
                                ×
                            </Button>
                        </Badge>
                    </div>
                </div>

                <div :class="styles.actionsRow">
                    <Input
                        v-model="newLocaleCode"
                        :placeholder="$t('Add locale code (e.g. es, de, ja)')"
                    />
                    <Button
                        type="button"
                        variant="outline"
                        @click="addSupportedLocale"
                    >
                        {{ $t('Add Locale') }}
                    </Button>
                    <Button
                        type="button"
                        variant="secondary"
                        :disabled="isSaving"
                        @click="handleSyncLangPacks"
                    >
                        {{ $t('Sync Laravel Lang') }}
                    </Button>
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('UI Localization') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Translate authentication, validation, and system messages using Laravel Lang files.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.ui_localization_enabled" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Content Localization') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Serve localized public pages, sections, SEO tags, and ad slots via Spatie Translatable.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.content_localization_enabled" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Localized Routes') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Enable locale-prefixed public URLs such as /fr/promo and /id/services.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.localized_routes_enabled" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Hide Default Locale in URL') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Serve the default system language cleanly at / without forcing /{default}.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.hide_default_locale_in_url" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Automatic Visitor Language Detection') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Detect visitor browser Accept-Language or GeoIP country (e.g. France -> French) automatically.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.auto_detect_locale" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Auto Redirect to Localized URL') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Redirect auto-detected visitors to /{locale} prefix when localized routes are active.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.auto_redirect_localized_route" />
                </div>
            </CardContent>
            <CardFooter :class="styles.cardFooter">
                <div>
                    <span v-if="statusMessage" :class="styles.statusBanner">
                        {{ statusMessage }}
                    </span>
                    <span v-if="errorMessage" :class="styles.errorBanner">
                        {{ errorMessage }}
                    </span>
                </div>
                <Button :disabled="isSaving" @click="handleSave">
                    {{
                        isSaving
                            ? $t('Saving...')
                            : $t('Save Language Settings')
                    }}
                </Button>
            </CardFooter>
        </Card>
    </div>
</template>
