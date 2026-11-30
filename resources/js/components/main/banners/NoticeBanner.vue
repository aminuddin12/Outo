<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertOctagon,
    AlertTriangle,
    CheckCircle2,
    Info,
    X,
} from '@lucide/vue';
import { computed } from 'vue';
import type { Component } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/composables/useI18n';
import bannersConfig from '@/configs/main/banners.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { MainBannerTone, MainSystemBanner } from '@/types';

type Props = {
    banner: MainSystemBanner;
    dismissible?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    dismissible: true,
});

const emit = defineEmits<{
    dismiss: [id: string];
}>();

const { t } = useI18n();

const styles = computed(() =>
    resolveSlotClasses(bannersConfig, {
        tone: props.banner.tone,
    }),
);

const iconMap: Record<MainBannerTone, Component> = {
    warning: AlertTriangle,
    danger: AlertOctagon,
    info: Info,
    success: CheckCircle2,
};

const activeIcon = computed<Component>(
    () => iconMap[props.banner.tone] ?? Info,
);
</script>

<template>
    <div :class="styles.wrapper" role="status">
        <div :class="styles.container">
            <div :class="styles.left">
                <div :class="styles.iconWrap">
                    <component :is="activeIcon" :class="styles.icon" />
                </div>
                <div :class="styles.body">
                    <div :class="styles.titleRow">
                        <p :class="styles.title">{{ t(props.banner.title) }}</p>
                        <Badge variant="outline">{{
                            t(props.banner.badge)
                        }}</Badge>
                    </div>
                    <p :class="styles.message">
                        {{ t(props.banner.message) }}
                    </p>
                </div>
            </div>

            <div :class="styles.actions">
                <Button
                    v-if="props.banner.actionLabel && props.banner.actionHref"
                    as-child
                    variant="outline"
                    size="sm"
                >
                    <Link :href="props.banner.actionHref">
                        {{ t(props.banner.actionLabel) }}
                    </Link>
                </Button>
                <Button
                    v-if="props.dismissible"
                    type="button"
                    variant="ghost"
                    size="icon"
                    :class="styles.dismissButton"
                    :aria-label="t('Dismiss system banner')"
                    @click="emit('dismiss', props.banner.id)"
                >
                    <X :class="styles.icon" />
                </Button>
            </div>
        </div>
    </div>
</template>
