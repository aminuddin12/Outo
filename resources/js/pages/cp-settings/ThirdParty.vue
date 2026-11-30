<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import Heading from '@/components/Heading.vue';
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
import { useI18n } from '@/composables/useI18n';
import { useSiteConfigApi } from '@/composables/useSiteConfigApi';
import siteConfig from '@/configs/settings/site-config.json';
import { resolveSlotClasses } from '@/lib/variantConfig';

type Props = {
    settings: {
        tracking_enabled: boolean;
        google_analytics_id: string | null;
        google_tag_manager_id: string | null;
        meta_pixel_id: string | null;
    };
    density?: keyof typeof siteConfig.variants.density;
};

const props = withDefaults(defineProps<Props>(), {
    density: 'comfortable',
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: '3rd Party',
                href: '/cp-settings/third-party',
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

const form = reactive({
    tracking_enabled: props.settings.tracking_enabled,
    google_analytics_id: props.settings.google_analytics_id ?? '',
    google_tag_manager_id: props.settings.google_tag_manager_id ?? '',
    meta_pixel_id: props.settings.meta_pixel_id ?? '',
});

const handleSave = async (): Promise<void> => {
    await request(
        '/api/v1/system/public-settings',
        'PATCH',
        {
            tracking_enabled: form.tracking_enabled,
            google_analytics_id: form.google_analytics_id || null,
            google_tag_manager_id: form.google_tag_manager_id || null,
            meta_pixel_id: form.meta_pixel_id || null,
        },
        t('3rd party analytics integrations updated.'),
    );
};
</script>

<template>
    <Head :title="$t('3rd Party - Site Configuration')" />

    <h1 :class="styles.srOnly">
        {{ $t('3rd Party Integrations and Analytics') }}
    </h1>

    <div :class="styles.page">
        <Heading
            variant="small"
            :title="$t('3rd Party Integrations')"
            :description="
                $t(
                    'Connect external analytics, tag managers, and conversion tracking pixels',
                )
            "
        />

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{ $t('Analytics & Pixels') }}</CardTitle>
                <CardDescription>
                    {{
                        $t(
                            'IDs configured here apply globally to public CMS pages unless overridden per page.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent :class="styles.cardBody">
                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Enable Public Tracking') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Emit tracking IDs inside public SEO metadata payloads.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.tracking_enabled" />
                </div>

                <div :class="styles.gridTwo">
                    <div :class="styles.field">
                        <Label for="google_analytics_id">{{
                            $t('Google Analytics ID (GA4)')
                        }}</Label>
                        <Input
                            id="google_analytics_id"
                            v-model="form.google_analytics_id"
                            placeholder="G-XXXXXXXXXX"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="google_tag_manager_id">{{
                            $t('Google Tag Manager ID')
                        }}</Label>
                        <Input
                            id="google_tag_manager_id"
                            v-model="form.google_tag_manager_id"
                            placeholder="GTM-XXXXXXX"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="meta_pixel_id">{{
                            $t('Meta Pixel ID')
                        }}</Label>
                        <Input
                            id="meta_pixel_id"
                            v-model="form.meta_pixel_id"
                            placeholder="123456789012345"
                        />
                    </div>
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
                    {{ isSaving ? $t('Saving...') : $t('Save Integrations') }}
                </Button>
            </CardFooter>
        </Card>
    </div>
</template>
