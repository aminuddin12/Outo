<script setup lang="ts">
import { ArrowUpRight } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import sectionsConfig from '@/configs/cms/sections.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicAdSlot } from '@/types';

type Props = {
    slot: PublicAdSlot;
    spacing?: keyof typeof sectionsConfig.variants.spacing;
};

const props = withDefaults(defineProps<Props>(), {
    spacing: 'default',
});

const styles = computed(() =>
    resolveSlotClasses(sectionsConfig, {
        spacing: props.spacing,
    }),
);
</script>

<template>
    <aside :class="styles.adSlotWrapper" :aria-label="props.slot.name">
        <Card :class="styles.adSlotCard">
            <CardContent :class="styles.adSlotContent">
                <div :class="styles.adSlotMeta">
                    <div :class="styles.adSlotBadgeRow">
                        <Badge v-if="props.slot.badge" variant="outline">
                            {{ props.slot.badge }}
                        </Badge>
                        <span
                            v-if="props.slot.sponsorName"
                            :class="styles.adSlotSponsor"
                        >
                            {{ props.slot.sponsorName }}
                        </span>
                    </div>
                    <p :class="styles.adSlotTitle">{{ props.slot.title }}</p>
                    <p
                        v-if="props.slot.description"
                        :class="styles.adSlotDescription"
                    >
                        {{ props.slot.description }}
                    </p>
                </div>

                <div v-if="props.slot.ctaLabel" :class="styles.adSlotActions">
                    <Button as-child variant="secondary" size="sm">
                        <a
                            :href="props.slot.targetUrl"
                            rel="sponsored noopener"
                        >
                            <span>{{ props.slot.ctaLabel }}</span>
                            <ArrowUpRight :class="styles.actionIcon" />
                        </a>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </aside>
</template>
