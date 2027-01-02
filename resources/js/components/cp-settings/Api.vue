<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import siteConfig from '@/configs/settings/site-config.json';
import { resolveSlotClasses } from '@/lib/variantConfig';

type ApiEndpoint = {
    method: string;
    path: string;
    description: string;
};

type ApiGroup = {
    name: string;
    prefix: string;
    endpoints: ApiEndpoint[];
};

type Props = {
    baseUrl: string;
    groups: ApiGroup[];
    density?: keyof typeof siteConfig.variants.density;
};

const props = withDefaults(defineProps<Props>(), {
    density: 'comfortable',
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'API',
                href: '/cp-settings/api',
            },
        ],
    },
});

const styles = computed(() =>
    resolveSlotClasses(siteConfig, {
        density: props.density,
    }),
);
</script>

<template>
    <Head :title="$t('API - Site Configuration')" />

    <h1 :class="styles.srOnly">
        {{ $t('API v1 Configuration and Endpoints') }}
    </h1>

    <div :class="styles.page">
        <div class="space-y-0.5">
            <h2 class="text-base font-semibold text-foreground">
                {{ $t('API v1 Architecture') }}
            </h2>
            <p class="text-xs text-muted-foreground">
                {{
                    $t(
                        'Versioned REST API endpoints grouped by domain under routes/API/v1',
                    )
                }}
            </p>
        </div>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{ $t('Base Endpoint') }}</CardTitle>
                <CardDescription>
                    {{
                        $t(
                            'All API v1 endpoints return JSON responses using Form Requests and Eloquent API Resources.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <span :class="styles.codePill">{{ props.baseUrl }}</span>
            </CardContent>
        </Card>

        <Card
            v-for="group in props.groups"
            :key="group.name"
            :class="styles.card"
        >
            <CardHeader>
                <CardTitle>{{ $t(group.name) }}</CardTitle>
                <CardDescription>{{ group.prefix }}</CardDescription>
            </CardHeader>
            <CardContent :class="styles.list">
                <div
                    v-for="endpoint in group.endpoints"
                    :key="`${endpoint.method}-${endpoint.path}`"
                    :class="styles.endpointRow"
                >
                    <div :class="styles.endpointLeft">
                        <Badge variant="secondary">{{ endpoint.method }}</Badge>
                        <span :class="styles.codePill">{{
                            endpoint.path
                        }}</span>
                    </div>
                    <span :class="styles.listSub">{{
                        $t(endpoint.description)
                    }}</span>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
