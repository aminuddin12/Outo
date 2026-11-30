<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed, ref } from 'vue';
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
import sectionsConfig from '@/configs/cms/sections.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicArticleItem, PublicArticlesSection } from '@/types';

type Props = {
    section: PublicArticlesSection;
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

const activeCategory = ref<string>('All');

const categories = computed<string[]>(() => {
    const unique = new Set(props.section.items.map((item) => item.category));

    return ['All', ...Array.from(unique)];
});

const filteredArticles = computed<PublicArticleItem[]>(() => {
    if (activeCategory.value === 'All') {
        return props.section.items;
    }

    return props.section.items.filter(
        (item) => item.category === activeCategory.value,
    );
});
</script>

<template>
    <section
        :class="styles.section"
        :aria-labelledby="`heading-${props.section.id}`"
    >
        <div :class="styles.sectionHeaderLeft">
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
        </div>

        <div :class="styles.filterBar">
            <Button
                v-for="category in categories"
                :key="category"
                type="button"
                size="sm"
                :variant="activeCategory === category ? 'default' : 'outline'"
                @click="activeCategory = category"
            >
                {{ $t(category) }}
            </Button>
        </div>

        <div :class="styles.featuresGrid">
            <Card
                v-for="article in filteredArticles"
                :key="article.title"
                :class="styles.featureCard"
            >
                <CardHeader>
                    <div :class="styles.articleMeta">
                        <Badge variant="secondary">{{
                            article.category
                        }}</Badge>
                        <span>{{ article.date }}</span>
                    </div>
                    <CardTitle>{{ article.title }}</CardTitle>
                </CardHeader>
                <CardContent>
                    <CardDescription>{{ article.excerpt }}</CardDescription>
                </CardContent>
                <CardFooter :class="styles.articleFooter">
                    <Button as-child variant="ghost" size="sm">
                        <Link :href="article.href">
                            <span>{{ $t('Read more') }}</span>
                            <ArrowRight :class="styles.actionIcon" />
                        </Link>
                    </Button>
                </CardFooter>
            </Card>
        </div>
    </section>
</template>
