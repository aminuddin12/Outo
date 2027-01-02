<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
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
import { useI18n } from '@/composables/useI18n';
import { useSiteConfigApi } from '@/composables/useSiteConfigApi';
import siteConfig from '@/configs/settings/site-config.json';
import { resolveSlotClasses } from '@/lib/variantConfig';

type BlockedIpRecord = {
    id: number;
    ip_address: string;
    reason: string;
    hit_count: number;
    is_permanent: boolean;
    is_active: boolean;
    blocked_until: string | null;
};

type Props = {
    settings: {
        anti_bot_enabled: boolean;
        anti_ddos_enabled: boolean;
        rate_limit_per_minute: number;
        burst_limit_per_10s: number;
        auto_ban_threshold: number;
        ban_duration_minutes: number;
        block_empty_user_agent: boolean;
        require_browser_headers: boolean;
        alert_email: string | null;
    };
    blockedIps: BlockedIpRecord[];
    stats: {
        blockedCount: number;
        blockedHits: number;
        totalVisits: number;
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
                title: 'Security',
                href: '/cp-settings/security',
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
    anti_bot_enabled: props.settings.anti_bot_enabled,
    anti_ddos_enabled: props.settings.anti_ddos_enabled,
    rate_limit_per_minute: props.settings.rate_limit_per_minute,
    burst_limit_per_10s: props.settings.burst_limit_per_10s,
    auto_ban_threshold: props.settings.auto_ban_threshold,
    ban_duration_minutes: props.settings.ban_duration_minutes,
    block_empty_user_agent: props.settings.block_empty_user_agent,
    require_browser_headers: props.settings.require_browser_headers,
    alert_email: props.settings.alert_email ?? '',
});

const blockForm = reactive({
    ip_address: '',
    reason: '',
    is_permanent: false,
});

const handleSave = async (): Promise<void> => {
    await request(
        '/api/v1/system/security/settings',
        'PATCH',
        {
            ...form,
            alert_email: form.alert_email || null,
        },
        t('Anti-bot and anti-DDoS rules updated.'),
    );
};

const handleBlockIp = async (): Promise<void> => {
    if (!blockForm.ip_address || !blockForm.reason) {
        return;
    }

    const result = await request(
        '/api/v1/system/security/blocked-ips',
        'POST',
        { ...blockForm },
        t('IP address added to blocklist.'),
    );

    if (result) {
        blockForm.ip_address = '';
        blockForm.reason = '';
        blockForm.is_permanent = false;
    }
};

const handleUnblockIp = async (id: number): Promise<void> => {
    await request(
        `/api/v1/system/security/blocked-ips/${id}`,
        'DELETE',
        undefined,
        t('IP address removed from blocklist.'),
    );
};
</script>

<template>
    <Head :title="$t('Security - Site Configuration')" />

    <h1 :class="styles.srOnly">
        {{ $t('Security, Anti-Bot, and Anti-DDoS') }}
    </h1>

    <div :class="styles.page">
        <div class="space-y-0.5">
            <h2 class="text-base font-semibold text-foreground">
                {{ $t('Security, Anti-Bot & Anti-DDoS') }}
            </h2>
            <p class="text-xs text-muted-foreground">
                {{
                    $t(
                        'Protect public CMS routes from automated bots, scrapers, and request floods',
                    )
                }}
            </p>
        </div>

        <div :class="styles.gridThree">
            <div :class="styles.statBox">
                <p :class="styles.statLabel">{{ $t('Active Blocked IPs') }}</p>
                <p :class="styles.statValue">{{ props.stats.blockedCount }}</p>
            </div>
            <div :class="styles.statBox">
                <p :class="styles.statLabel">
                    {{ $t('Blocked Bot / DDoS Hits') }}
                </p>
                <p :class="styles.statValue">{{ props.stats.blockedHits }}</p>
            </div>
            <div :class="styles.statBox">
                <p :class="styles.statLabel">
                    {{ $t('Logged Public Visits') }}
                </p>
                <p :class="styles.statValue">{{ props.stats.totalVisits }}</p>
            </div>
        </div>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{ $t('Shielding & Rate Limits') }}</CardTitle>
                <CardDescription>
                    {{
                        $t(
                            'Control automated traffic inspection and throttling rules.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent :class="styles.cardBody">
                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Anti-Bot Shield') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Block scrapers, headless browsers, and malicious scanner signatures.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.anti_bot_enabled" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Anti-DDoS Rate Limiter') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Throttle high-frequency traffic and auto-ban repeat offenders.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.anti_ddos_enabled" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Block Empty User-Agent') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Reject requests arriving without a client User-Agent string.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.block_empty_user_agent" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Strict Human Browser Headers') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Require Accept and Accept-Language headers on public routes.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="form.require_browser_headers" />
                </div>

                <div :class="styles.gridTwo">
                    <div :class="styles.field">
                        <Label for="rate_limit_per_minute">{{
                            $t('Max Requests / Minute')
                        }}</Label>
                        <Input
                            id="rate_limit_per_minute"
                            v-model.number="form.rate_limit_per_minute"
                            type="number"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="burst_limit_per_10s">{{
                            $t('Burst Limit / 10 Seconds')
                        }}</Label>
                        <Input
                            id="burst_limit_per_10s"
                            v-model.number="form.burst_limit_per_10s"
                            type="number"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="auto_ban_threshold">{{
                            $t('Auto-Ban Strike Threshold')
                        }}</Label>
                        <Input
                            id="auto_ban_threshold"
                            v-model.number="form.auto_ban_threshold"
                            type="number"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="ban_duration_minutes">{{
                            $t('Ban Duration (Minutes)')
                        }}</Label>
                        <Input
                            id="ban_duration_minutes"
                            v-model.number="form.ban_duration_minutes"
                            type="number"
                        />
                    </div>
                </div>

                <div :class="styles.field">
                    <Label for="alert_email">{{
                        $t('Security Incident Alert Email')
                    }}</Label>
                    <Input
                        id="alert_email"
                        v-model="form.alert_email"
                        type="email"
                        placeholder="security@example.com"
                    />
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
                            : $t('Save Security Settings')
                    }}
                </Button>
            </CardFooter>
        </Card>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{ $t('IP Blocklist') }}</CardTitle>
                <CardDescription>
                    {{
                        $t(
                            'Block suspicious IPs manually or lift automated bans.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent :class="styles.cardBody">
                <div :class="styles.gridTwo">
                    <div :class="styles.field">
                        <Label for="block_ip">{{ $t('IP Address') }}</Label>
                        <Input
                            id="block_ip"
                            v-model="blockForm.ip_address"
                            placeholder="198.51.100.77"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="block_reason">{{ $t('Reason') }}</Label>
                        <Input
                            id="block_reason"
                            v-model="blockForm.reason"
                            :placeholder="$t('Scraper activity')"
                        />
                    </div>
                </div>

                <div :class="styles.actionsRow">
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="isSaving"
                        @click="handleBlockIp"
                    >
                        {{ $t('Block IP Address') }}
                    </Button>
                </div>

                <div :class="styles.list">
                    <div
                        v-for="item in props.blockedIps"
                        :key="item.id"
                        :class="styles.listItem"
                    >
                        <div :class="styles.listMeta">
                            <div :class="styles.listTitleRow">
                                <span :class="styles.codePill">{{
                                    item.ip_address
                                }}</span>
                                <Badge variant="outline">{{
                                    item.reason
                                }}</Badge>
                            </div>
                            <p :class="styles.listSub">
                                {{ $t('Hits') }}: {{ item.hit_count }} •
                                {{
                                    item.is_permanent
                                        ? $t('Permanent')
                                        : (item.blocked_until ??
                                          $t('Temporary'))
                                }}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="isSaving"
                            @click="handleUnblockIp(item.id)"
                        >
                            {{ $t('Unblock') }}
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
