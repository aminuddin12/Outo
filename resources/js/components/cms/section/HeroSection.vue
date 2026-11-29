<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { motion } from 'motion-v';
import { computed } from 'vue';
import { CmsMediaFrame } from '@/components/cms/image';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import sectionsConfig from '@/configs/cms/sections.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicHeroSection } from '@/types';

type Props = {
    section: PublicHeroSection;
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
    <section :class="styles.section" aria-labelledby="hero-heading">
        <div :class="styles.heroGrid">
            <motion.div
                :initial="{ opacity: 0, y: 12 }"
                :animate="{ opacity: 1, y: 0 }"
                :transition="{ duration: 0.25, ease: 'easeOut' }"
                :class="styles.heroContent"
            >
                <Badge variant="secondary">{{ props.section.badge }}</Badge>
                <h1 id="hero-heading" :class="styles.heroTitle">
                    {{ props.section.heading }}
                </h1>
                <p :class="styles.heroSubtitle">
                    {{ props.section.subheading }}
                </p>
                <div :class="styles.heroActions">
                    <Button as-child size="lg">
                        <Link :href="props.section.primaryAction.href">
                            <span>{{ props.section.primaryAction.label }}</span>
                            <ArrowRight :class="styles.actionIcon" />
                        </Link>
                    </Button>
                    <Button
                        v-if="props.section.secondaryAction"
                        as-child
                        variant="outline"
                        size="lg"
                    >
                        <Link :href="props.section.secondaryAction.href">
                            {{ props.section.secondaryAction.label }}
                        </Link>
                    </Button>
                </div>
            </motion.div>

            <motion.div
                :initial="{ opacity: 0, scale: 0.98 }"
                :animate="{ opacity: 1, scale: 1 }"
                :transition="{ delay: 0.08, duration: 0.28, ease: 'easeOut' }"
                :class="styles.heroMedia"
            >
                <CmsMediaFrame :media="props.section.media" />
            </motion.div>
        </div>
    </section>
</template>
