<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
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
import { useI18n } from '@/composables/useI18n';
import { useSiteConfigApi } from '@/composables/useSiteConfigApi';
import siteConfig from '@/configs/settings/site-config.json';
import { resolveSlotClasses } from '@/lib/variantConfig';

type Props = {
    diagnostics: {
        environment: string;
        phpVersion: string;
        laravelVersion: string;
        debugbarEnabled: boolean;
        telescopeEnabled: boolean;
        telescopePath: string;
        sitemapUrl: string;
        activityLogsCount: number;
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
                title: 'Developer',
                href: '/cp-settings/developer',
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

const handleRegenerateSitemap = async (): Promise<void> => {
    await request(
        '/api/v1/system/sitemap/regenerate',
        'POST',
        undefined,
        t('Sitemap regeneration queued.'),
    );
};

const handleTriggerBackup = async (): Promise<void> => {
    await request(
        '/api/v1/system/backups',
        'POST',
        { only_db: true },
        t('Database backup queued.'),
    );
};
</script>

<template>
    <Head :title="$t('Developer - Site Configuration')" />

    <h1 :class="styles.srOnly">
        {{ $t('Developer Diagnostics and Maintenance') }}
    </h1>

    <div :class="styles.page">
        <div class="space-y-0.5">
            <h2 class="text-base font-semibold text-foreground">
                {{ $t('Developer Tools') }}
            </h2>
            <p class="text-xs text-muted-foreground">
                {{
                    $t(
                        'Inspect runtime diagnostics, Telescope, Debugbar, sitemap builds, and backups',
                    )
                }}
            </p>
        </div>

        <div :class="styles.gridThree">
            <div :class="styles.statBox">
                <p :class="styles.statLabel">{{ $t('Environment / PHP') }}</p>
                <p :class="styles.statValue">
                    {{ props.diagnostics.environment }} /
                    {{ props.diagnostics.phpVersion }}
                </p>
            </div>
            <div :class="styles.statBox">
                <p :class="styles.statLabel">{{ $t('Laravel Framework') }}</p>
                <p :class="styles.statValue">
                    v{{ props.diagnostics.laravelVersion }}
                </p>
            </div>
            <div :class="styles.statBox">
                <p :class="styles.statLabel">
                    {{ $t('Activity Log Entries') }}
                </p>
                <p :class="styles.statValue">
                    {{ props.diagnostics.activityLogsCount }}
                </p>
            </div>
        </div>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{ $t('Maintenance & Observability') }}</CardTitle>
                <CardDescription>
                    {{
                        $t(
                            'Trigger sitemap builds, database backups, and Excel page exports directly.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent :class="styles.cardBody">
                <div :class="styles.actionsRow">
                    <Badge variant="outline">
                        Telescope:
                        {{
                            props.diagnostics.telescopeEnabled
                                ? $t('Enabled')
                                : $t('Disabled')
                        }}
                    </Badge>
                    <Badge variant="outline">
                        Debugbar:
                        {{
                            props.diagnostics.debugbarEnabled
                                ? $t('Enabled')
                                : $t('Disabled')
                        }}
                    </Badge>
                </div>

                <div :class="styles.actionsRow">
                    <Button
                        type="button"
                        :disabled="isSaving"
                        @click="handleRegenerateSitemap"
                    >
                        {{ $t('Regenerate Sitemap') }}
                    </Button>
                    <Button
                        type="button"
                        variant="secondary"
                        :disabled="isSaving"
                        @click="handleTriggerBackup"
                    >
                        {{ $t('Queue DB Backup') }}
                    </Button>
                    <Button as-child variant="outline">
                        <a href="/api/v1/cms/pages/export">{{
                            $t('Export Pages XLSX')
                        }}</a>
                    </Button>
                    <Button as-child variant="ghost">
                        <a
                            :href="props.diagnostics.sitemapUrl"
                            target="_blank"
                            >{{ $t('Open sitemap.xml') }}</a
                        >
                    </Button>
                    <Button as-child variant="ghost">
                        <a
                            :href="props.diagnostics.telescopePath"
                            target="_blank"
                            >{{ $t('Open Telescope') }}</a
                        >
                    </Button>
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
            </CardFooter>
        </Card>
    </div>
</template>
