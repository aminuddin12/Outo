<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import sectionsConfig from '@/configs/cms/sections.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicFeaturesSection } from '@/types';

type Props = {
    section: PublicFeaturesSection;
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
        <div :class="styles.sectionHeader">
            <Badge variant="outline">{{ props.section.badge }}</Badge>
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

        <div :class="styles.featuresGrid">
            <Card
                v-for="item in props.section.items"
                :key="item.title"
                :class="styles.featureCard"
            >
                <CardHeader :class="styles.featureHeader">
                    <CardTitle>{{ item.title }}</CardTitle>
                    <Badge variant="secondary">{{ item.badge }}</Badge>
                </CardHeader>
                <CardContent>
                    <CardDescription>{{ item.description }}</CardDescription>
                </CardContent>
            </Card>
        </div>
    </section>
</template>
