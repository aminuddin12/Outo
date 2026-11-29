<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import Heading from '@/components/Heading.vue';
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
        'Anti-bot and anti-DDoS rules updated.',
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
        'IP address added to blocklist.',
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
        'IP address removed from blocklist.',
    );
};
</script>

<template>
    <Head title="Security - Site Configuration" />

    <h1 :class="styles.srOnly">Security, Anti-Bot, and Anti-DDoS</h1>

    <div :class="styles.page">
        <Heading
            variant="small"
            title="Security, Anti-Bot & Anti-DDoS"
            description="Protect public CMS routes from automated bots, scrapers, and request floods"
        />

        <div :class="styles.gridThree">
            <div :class="styles.statBox">
                <p :class="styles.statLabel">Active Blocked IPs</p>
                <p :class="styles.statValue">{{ props.stats.blockedCount }}</p>
            </div>
            <div :class="styles.statBox">
                <p :class="styles.statLabel">Blocked Bot / DDoS Hits</p>
                <p :class="styles.statValue">{{ props.stats.blockedHits }}</p>
            </div>
            <div :class="styles.statBox">
                <p :class="styles.statLabel">Logged Public Visits</p>
                <p :class="styles.statValue">{{ props.stats.totalVisits }}</p>
            </div>
        </div>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>Shielding & Rate Limits</CardTitle>
                <CardDescription>
                    Control automated traffic inspection and throttling rules.
                </CardDescription>
            </CardHeader>
            <CardContent :class="styles.cardBody">
                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">Anti-Bot Shield</p>
                        <p :class="styles.toggleDescription">
                            Block scrapers, headless browsers, and malicious
                            scanner signatures.
                        </p>
                    </div>
                    <Checkbox v-model="form.anti_bot_enabled" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            Anti-DDoS Rate Limiter
                        </p>
                        <p :class="styles.toggleDescription">
                            Throttle high-frequency traffic and auto-ban repeat
                            offenders.
                        </p>
                    </div>
                    <Checkbox v-model="form.anti_ddos_enabled" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            Block Empty User-Agent
                        </p>
                        <p :class="styles.toggleDescription">
                            Reject requests arriving without a client User-Agent
                            string.
                        </p>
                    </div>
                    <Checkbox v-model="form.block_empty_user_agent" />
                </div>

                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            Strict Human Browser Headers
                        </p>
                        <p :class="styles.toggleDescription">
                            Require Accept and Accept-Language headers on public
                            routes.
                        </p>
                    </div>
                    <Checkbox v-model="form.require_browser_headers" />
                </div>

                <div :class="styles.gridTwo">
                    <div :class="styles.field">
                        <Label for="rate_limit_per_minute"
                            >Max Requests / Minute</Label
                        >
                        <Input
                            id="rate_limit_per_minute"
                            v-model.number="form.rate_limit_per_minute"
                            type="number"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="burst_limit_per_10s"
                            >Burst Limit / 10 Seconds</Label
                        >
                        <Input
                            id="burst_limit_per_10s"
                            v-model.number="form.burst_limit_per_10s"
                            type="number"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="auto_ban_threshold"
                            >Auto-Ban Strike Threshold</Label
                        >
                        <Input
                            id="auto_ban_threshold"
                            v-model.number="form.auto_ban_threshold"
                            type="number"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="ban_duration_minutes"
                            >Ban Duration (Minutes)</Label
                        >
                        <Input
                            id="ban_duration_minutes"
                            v-model.number="form.ban_duration_minutes"
                            type="number"
                        />
                    </div>
                </div>

                <div :class="styles.field">
                    <Label for="alert_email"
                        >Security Incident Alert Email</Label
                    >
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
                    {{ isSaving ? 'Saving...' : 'Save Security Settings' }}
                </Button>
            </CardFooter>
        </Card>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>IP Blocklist</CardTitle>
                <CardDescription>
                    Block suspicious IPs manually or lift automated bans.
                </CardDescription>
            </CardHeader>
            <CardContent :class="styles.cardBody">
                <div :class="styles.gridTwo">
                    <div :class="styles.field">
                        <Label for="block_ip">IP Address</Label>
                        <Input
                            id="block_ip"
                            v-model="blockForm.ip_address"
                            placeholder="198.51.100.77"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="block_reason">Reason</Label>
                        <Input
                            id="block_reason"
                            v-model="blockForm.reason"
                            placeholder="Scraper activity"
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
                        Block IP Address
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
                                Hits: {{ item.hit_count }} •
                                {{
                                    item.is_permanent
                                        ? 'Permanent'
                                        : (item.blocked_until ?? 'Temporary')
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
                            Unblock
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
