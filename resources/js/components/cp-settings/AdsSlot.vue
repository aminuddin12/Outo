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

type AdSlotRecord = {
    id: number;
    key: string;
    name: string;
    placement: string;
    format: string;
    page_slug: string | null;
    badge: string | null;
    title: string;
    target_url: string;
    is_active: boolean;
    impressions_count: number;
    clicks_count: number;
};

type Props = {
    adSlotsEnabled: boolean;
    slots: AdSlotRecord[];
    density?: keyof typeof siteConfig.variants.density;
};

const props = withDefaults(defineProps<Props>(), {
    density: 'comfortable',
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Ads Slot',
                href: '/cp-settings/ads-slot',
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

const globalEnabled = ref(props.adSlotsEnabled);

const newSlot = reactive({
    key: '',
    name: '',
    placement: 'between_sections',
    format: 'card',
    badge: 'Sponsored',
    title: '',
    target_url: '/promo',
});

const handleToggleGlobal = async (): Promise<void> => {
    await request(
        '/api/v1/system/public-settings',
        'PATCH',
        { ad_slots_enabled: globalEnabled.value },
        t('Global ad slot visibility updated.'),
    );
};

const handleCreateSlot = async (): Promise<void> => {
    if (!newSlot.key || !newSlot.name || !newSlot.title) {
        return;
    }

    const created = await request(
        '/api/v1/cms/ad-slots',
        'POST',
        { ...newSlot, is_active: true },
        t('Ad slot created.'),
    );

    if (created) {
        newSlot.key = '';
        newSlot.name = '';
        newSlot.title = '';
    }
};

const handleToggleSlotActive = async (slot: AdSlotRecord): Promise<void> => {
    await request(
        `/api/v1/cms/ad-slots/${slot.id}`,
        'PATCH',
        { is_active: !slot.is_active },
        t('Ad slot status updated.'),
    );
};

const handleDeleteSlot = async (id: number): Promise<void> => {
    await request(
        `/api/v1/cms/ad-slots/${id}`,
        'DELETE',
        undefined,
        t('Ad slot deleted.'),
    );
};
</script>

<template>
    <Head :title="$t('Ads Slot - Site Configuration')" />

    <h1 :class="styles.srOnly">{{ $t('Ads Slot Management') }}</h1>

    <div :class="styles.page">
        <div class="space-y-0.5">
            <h2 class="text-base font-semibold text-foreground">
                {{ $t('Ads Slot Management') }}
            </h2>
            <p class="text-xs text-muted-foreground">
                {{
                    $t(
                        'Control sponsored banners, placement slots, impressions, and click tracking across public CMS pages',
                    )
                }}
            </p>
        </div>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{ $t('Global Ad Delivery') }}</CardTitle>
                <CardDescription>
                    {{
                        $t(
                            'Enable or pause all ad placements globally without deleting individual slot records.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div :class="styles.toggleRow">
                    <div :class="styles.toggleText">
                        <p :class="styles.toggleTitle">
                            {{ $t('Ad Slots Enabled') }}
                        </p>
                        <p :class="styles.toggleDescription">
                            {{
                                $t(
                                    'Render scheduled ad banners on matching public pages.',
                                )
                            }}
                        </p>
                    </div>
                    <Checkbox v-model="globalEnabled" />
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
                <Button :disabled="isSaving" @click="handleToggleGlobal">
                    {{ $t('Save Delivery Mode') }}
                </Button>
            </CardFooter>
        </Card>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{ $t('Create New Ad Slot') }}</CardTitle>
                <CardDescription>
                    {{
                        $t(
                            'Add a banner, card, or leaderboard slot to public routes.',
                        )
                    }}
                </CardDescription>
            </CardHeader>
            <CardContent :class="styles.cardBody">
                <div :class="styles.gridTwo">
                    <div :class="styles.field">
                        <Label for="slot_key">{{ $t('Unique Key') }}</Label>
                        <Input
                            id="slot_key"
                            v-model="newSlot.key"
                            placeholder="promo-top-banner"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="slot_name">{{ $t('Slot Name') }}</Label>
                        <Input
                            id="slot_name"
                            v-model="newSlot.name"
                            placeholder="Promo Top Banner"
                        />
                    </div>
                    <div :class="styles.field">
                        <Label for="slot_placement">{{
                            $t('Placement')
                        }}</Label>
                        <Select v-model="newSlot.placement">
                            <SelectTrigger id="slot_placement">
                                <SelectValue :placeholder="$t('Placement')" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="header_banner">
                                    {{ $t('Header Banner') }}
                                </SelectItem>
                                <SelectItem value="between_sections">
                                    {{ $t('Between Sections') }}
                                </SelectItem>
                                <SelectItem value="footer_banner">
                                    {{ $t('Footer Banner') }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div :class="styles.field">
                        <Label for="slot_target">{{ $t('Target URL') }}</Label>
                        <Input
                            id="slot_target"
                            v-model="newSlot.target_url"
                            placeholder="/promo"
                        />
                    </div>
                </div>
                <div :class="styles.field">
                    <Label for="slot_title">{{ $t('Display Headline') }}</Label>
                    <Input
                        id="slot_title"
                        v-model="newSlot.title"
                        :placeholder="$t('Headline shown to public visitors')"
                    />
                </div>
            </CardContent>
            <CardFooter :class="styles.cardFooter">
                <Button :disabled="isSaving" @click="handleCreateSlot">
                    {{ $t('Create Ad Slot') }}
                </Button>
            </CardFooter>
        </Card>

        <Card :class="styles.card">
            <CardHeader>
                <CardTitle>{{ $t('Configured Slots') }}</CardTitle>
                <CardDescription>
                    {{ $t('Active placements sorted by priority.') }}
                </CardDescription>
            </CardHeader>
            <CardContent :class="styles.list">
                <div
                    v-for="slot in props.slots"
                    :key="slot.id"
                    :class="styles.listItem"
                >
                    <div :class="styles.listMeta">
                        <div :class="styles.listTitleRow">
                            <span :class="styles.listTitle">{{
                                slot.title
                            }}</span>
                            <Badge variant="outline">{{
                                slot.placement
                            }}</Badge>
                            <Badge
                                :variant="
                                    slot.is_active ? 'default' : 'secondary'
                                "
                            >
                                {{
                                    slot.is_active ? $t('Active') : $t('Paused')
                                }}
                            </Badge>
                        </div>
                        <p :class="styles.listSub">
                            {{ $t('Key') }}: {{ slot.key }} •
                            {{ $t('Impressions') }}:
                            {{ slot.impressions_count }} • {{ $t('Clicks') }}:
                            {{ slot.clicks_count }}
                        </p>
                    </div>
                    <div :class="styles.actionsRow">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="isSaving"
                            @click="handleToggleSlotActive(slot)"
                        >
                            {{ slot.is_active ? $t('Pause') : $t('Activate') }}
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            :disabled="isSaving"
                            @click="handleDeleteSlot(slot.id)"
                        >
                            {{ $t('Delete') }}
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
