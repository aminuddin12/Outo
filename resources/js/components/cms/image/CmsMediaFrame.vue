<script setup lang="ts">
import { computed } from 'vue';
import PlaceholderPattern from '@/components/PlaceholderPattern.vue';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import mediaConfig from '@/configs/cms/media.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicMediaData } from '@/types';

type Props = {
    media: PublicMediaData;
};

const props = defineProps<Props>();

const styles = computed(() =>
    resolveSlotClasses(mediaConfig, {
        ratio: props.media.ratio,
    }),
);
</script>

<template>
    <Card :class="styles.card">
        <div :class="styles.frame">
            <img
                v-if="props.media.src"
                :src="props.media.src"
                :alt="props.media.alt"
                :class="styles.image"
            />
            <template v-else>
                <PlaceholderPattern />
                <div :class="styles.wireframeOverlay">
                    <div :class="styles.wireframeTop">
                        <Badge variant="secondary">{{
                            props.media.badge
                        }}</Badge>
                    </div>
                    <div :class="styles.wireframeBars">
                        <Skeleton :class="styles.barWide" />
                        <Skeleton :class="styles.barMid" />
                        <Skeleton :class="styles.barShort" />
                    </div>
                </div>
            </template>
        </div>

        <div :class="styles.meta">
            <span :class="styles.title">{{ props.media.title }}</span>
            <span :class="styles.caption">{{ props.media.caption }}</span>
        </div>
    </Card>
</template>
