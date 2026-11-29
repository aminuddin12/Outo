<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import sectionsConfig from '@/configs/cms/sections.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { PublicFaqSection } from '@/types';

type Props = {
    section: PublicFaqSection;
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

const openIndex = ref<number | null>(0);

const toggleIndex = (index: number): void => {
    openIndex.value = openIndex.value === index ? null : index;
};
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

        <div :class="styles.faqContainer">
            <Card
                v-for="(item, index) in props.section.items"
                :key="item.question"
                :class="styles.faqItem"
            >
                <Collapsible
                    :open="openIndex === index"
                    @update:open="() => toggleIndex(index)"
                >
                    <CollapsibleTrigger as-child>
                        <button type="button" :class="styles.faqTrigger">
                            <span>{{ item.question }}</span>
                            <ChevronDown
                                :class="styles.faqChevron"
                                aria-hidden="true"
                            />
                        </button>
                    </CollapsibleTrigger>
                    <CollapsibleContent :class="styles.faqContent">
                        {{ item.answer }}
                    </CollapsibleContent>
                </Collapsible>
            </Card>
        </div>
    </section>
</template>
