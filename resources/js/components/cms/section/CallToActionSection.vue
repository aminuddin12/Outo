<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import sectionsConfig from '@/configs/cms/sections.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicCtaSection } from '@/types';

type Props = {
    section: PublicCtaSection;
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
    <section
        :class="styles.section"
        :aria-labelledby="`heading-${props.section.id}`"
    >
        <Card :class="styles.ctaCard">
            <CardContent :class="styles.ctaContent">
                <div :class="styles.ctaText">
                    <Badge variant="secondary">{{ props.section.badge }}</Badge>
                    <h2
                        :id="`heading-${props.section.id}`"
                        :class="styles.sectionTitle"
                    >
                        {{ props.section.heading }}
                    </h2>
                    <p :class="styles.sectionSubtitle">
                        {{ props.section.subheading }}
                    </p>
                </div>

                <div :class="styles.ctaActions">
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
            </CardContent>
        </Card>
    </section>
</template>
