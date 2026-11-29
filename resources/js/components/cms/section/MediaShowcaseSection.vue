<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import { CmsMediaFrame } from '@/components/cms/image';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import sectionsConfig from '@/configs/cms/sections.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicShowcaseSection } from '@/types';

type Props = {
    section: PublicShowcaseSection;
    isPrimary?: boolean;
    spacing?: keyof typeof sectionsConfig.variants.spacing;
};

const props = withDefaults(defineProps<Props>(), {
    isPrimary: false,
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
        <div :class="styles.showcaseGrid">
            <div :class="styles.showcaseContent">
                <Badge variant="outline">{{ props.section.badge }}</Badge>
                <component
                    :is="props.isPrimary ? 'h1' : 'h2'"
                    :id="`heading-${props.section.id}`"
                    :class="styles.sectionTitle"
                >
                    {{ props.section.heading }}
                </component>
                <p :class="styles.sectionSubtitle">
                    {{ props.section.subheading }}
                </p>

                <div :class="styles.highlightList">
                    <div
                        v-for="item in props.section.highlights"
                        :key="item.label"
                        :class="styles.highlightItem"
                    >
                        <p :class="styles.highlightLabel">{{ item.label }}</p>
                        <p :class="styles.highlightDetail">{{ item.detail }}</p>
                    </div>
                </div>

                <Button as-child variant="outline">
                    <Link :href="props.section.action.href">
                        <span>{{ props.section.action.label }}</span>
                        <ArrowRight :class="styles.actionIcon" />
                    </Link>
                </Button>
            </div>

            <div :class="styles.showcaseMedia">
                <CmsMediaFrame :media="props.section.media" />
            </div>
        </div>
    </section>
</template>
