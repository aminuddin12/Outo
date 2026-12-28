<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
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

type PublicPageOption = {
    slug: string;
    title: string;
};

type Props = {
    settings: {
        default_entry_slug: string;
        default_entry_mode: 'render' | 'redirect';
        site_name: string;
        site_tagline: string;
        seo_title_template: string;
        seo_default_description: string;
        seo_robots: string;
        sitemap_enabled: boolean;
    };
    pages: PublicPageOption[];
    density?: keyof typeof siteConfig.variants.density;
};

const props = withDefaults(defineProps<Props>(), {
    density: 'comfortable',
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Appearance',
                href: '/cp-settings/appearance',
            },
        ],
    },
});

const styles = computed(() =>
    resolveSlotClasses(siteConfig, {
        density: props.density,
    }),
);

const { isSaving, statusMessage, errorMessage, request } = useSiteConfigApi();
const { t } = useI18n();

const form = reactive({
    default_entry_slug: props.settings.default_entry_slug,
    default_entry_mode: props.settings.default_entry_mode,
    site_name: props.settings.site_name,
    site_tagline: props.settings.site_tagline,
    seo_title_template: props.settings.seo_title_template,
    seo_default_description: props.settings.seo_default_description,
    seo_robots: props.settings.seo_robots,
    sitemap_enabled: props.settings.sitemap_enabled,
});

const handleSave = async (): Promise<void> => {
    await request(
        '/api/v1/system/public-settings',
        'PATCH',
        { ...form },
        t('Appearance and public entry settings updated.'),
    );
};
</script>

<template>
    <Head :title="$t('Appearance - Site Configuration')" />

    <h1 :class="styles.srOnly">{{ $t('Appearance and Site Identity') }}</h1>

    <div :class="styles.page">
        <Heading
            variant="small"
            :title="$t('Appearance & Public Entry')"
            :description="
                $t(
                    'Configure theme preferences, default root landing route, and global SEO branding',
                )
            "
        />

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{ $t('Workspace Theme') }}</CardTitle>
                <CardDescription>
                    {{ $t('Choose your default workspace color scheme.') }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <AppearanceTabs />
            </CardContent>
        </Card>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{
                    $t('Public Root Route & Brand Identity')
                }}</CardTitle>
                <CardDescription>
                    {{
                        $t(
                            'Set which published CMS slug loads first when visitors open / and customize SEO title templates.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent :class="styles.cardBody">
                <div :class="styles.gridTwo">
                    <div :class="styles.field">
                        <Label for="default_entry_slug">{{
                            $t('Default Landing Slug (/)')
                        }}</Label>
                        <Select v-model="form.default_entry_slug">
                            <SelectTrigger id="default_entry_slug">
                                <SelectValue
                                    :placeholder="$t('Select default page')"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="pageItem in props.pages"
                                    :key="pageItem.slug"
                                    :value="pageItem.slug"
                                >
                                    /{{ pageItem.slug }} — {{ pageItem.title }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.field">
                        <Label for="default_entry_mode">{{
                            $t('Root Resolution Mode')
                        }}</Label>
                        <Select v-model="form.default_entry_mode">
                            <SelectTrigger id="default_entry_mode">
                                <SelectValue :placeholder="$t('Select mode')" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="render">
                                    {{ $t('Render directly at /') }}
                                </SelectItem>
                                <SelectItem value="redirect">
                                    {{ $t('HTTP 302 Redirect to slug') }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div :class="styles.field">
                        <Label for="site_name">{{ $t('Site Name') }}</Label>
                        <Input id="site_name" v-model="form.site_name" />
                    </div>

                    <div :class="styles.field">
                        <Label for="site_tagline">{{
                            $t('Site Tagline')
                        }}</Label>
                        <Input id="site_tagline" v-model="form.site_tagline" />
                    </div>

                    <div :class="styles.field">
                        <Label for="seo_title_template">{{
                            $t('SEO Title Template')
                        }}</Label>
                        <Input
                            id="seo_title_template"
                            v-model="form.seo_title_template"
                        />
                    </div>

                    <div :class="styles.field">
                        <Label for="seo_robots">{{
                            $t('Default Robots Directive')
                        }}</Label>
                        <Input id="seo_robots" v-model="form.seo_robots" />
                    </div>
                </div>

                <div :class="styles.field">
                    <Label for="seo_default_description">{{
                        $t('Default Meta Description')
                    }}</Label>
                    <Input
                        id="seo_default_description"
                        v-model="form.seo_default_description"
                    />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Public XML Sitemap') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Expose /sitemap.xml with alternate localized URLs.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.sitemap_enabled" />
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
                    {{ isSaving ? $t('Saving...') : $t('Save Appearance') }}
                </Button>
            </CardFooter>
        </Card>
    </div>
</template>
