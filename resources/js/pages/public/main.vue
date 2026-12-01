<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { AnimatePresence, motion } from 'motion-v';
import { computed } from 'vue';
import type { Component } from 'vue';
import { AdSlotBanner } from '@/components/cms/section';
import { usePublicTelemetry } from '@/composables/usePublicTelemetry';
import pageConfig from '@/configs/public/page.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import { publicSectionRegistry } from '@/pages/public';
import type { PublicAdSlot, PublicPageData, PublicSectionType } from '@/types';

type Props = {
    page: PublicPageData;
    rhythm?: keyof typeof pageConfig.variants.rhythm;
};

const props = withDefaults(defineProps<Props>(), {
    rhythm: 'default',
});

const telemetrySlug = computed(() => props.page.slug || 'home');
const telemetryLocale = computed(() => props.page.locale || 'en');

usePublicTelemetry(telemetrySlug, telemetryLocale);

const resolvedRhythm = computed<keyof typeof pageConfig.variants.rhythm>(() => {
    if (props.page.rhythm === 'spacious') {
        return 'spaced';
    }

    return props.rhythm;
});

const styles = computed(() =>
    resolveSlotClasses(pageConfig, {
        rhythm: resolvedRhythm.value,
    }),
);

const adSlots = computed<PublicAdSlot[]>(() => props.page.adSlots ?? []);

const headerAdSlots = computed(() =>
    adSlots.value.filter((slot) => slot.placement === 'header_banner'),
);

const inlineAdSlots = computed(() =>
    adSlots.value.filter(
        (slot) =>
            slot.placement === 'between_sections' ||
            slot.placement === 'inline' ||
            slot.placement === 'sidebar',
    ),
);

const footerAdSlots = computed(() =>
    adSlots.value.filter((slot) => slot.placement === 'footer_banner'),
);

const resolveSectionComponent = (type: PublicSectionType): Component =>
    publicSectionRegistry[type];
</script>

<template>
    <Head :title="props.page.seo?.title ?? props.page.title">
        <meta
            v-if="props.page.seo?.description"
            head-key="description"
            name="description"
            :content="props.page.seo.description"
        />
        <meta
            v-if="props.page.seo?.keywords"
            head-key="keywords"
            name="keywords"
            :content="props.page.seo.keywords"
        />
        <meta
            v-if="props.page.seo?.robots"
            head-key="robots"
            name="robots"
            :content="props.page.seo.robots"
        />
        <link
            v-if="props.page.seo?.canonicalUrl"
            head-key="canonical"
            rel="canonical"
            :href="props.page.seo.canonicalUrl"
        />
        <meta
            v-if="props.page.seo?.og.title"
            head-key="og:title"
            property="og:title"
            :content="props.page.seo.og.title"
        />
        <meta
            v-if="props.page.seo?.og.description"
            head-key="og:description"
            property="og:description"
            :content="props.page.seo.og.description"
        />
    </Head>

    <AnimatePresence mode="wait">
        <motion.div
            :key="props.page.slug"
            :initial="{ opacity: 0 }"
            :animate="{ opacity: 1 }"
            :exit="{ opacity: 0 }"
            :transition="{ duration: 0.2, ease: 'easeOut' }"
            :class="styles.page"
        >
            <AdSlotBanner
                v-for="slot in headerAdSlots"
                :key="slot.key"
                :slot="slot"
            />

            <template
                v-for="(block, index) in props.page.sections"
                :key="block.id"
            >
                <component
                    :is="resolveSectionComponent(block.type)"
                    :section="block"
                    :is-primary="index === 0"
                />

                <template v-if="index === 0">
                    <AdSlotBanner
                        v-for="slot in inlineAdSlots"
                        :key="slot.key"
                        :slot="slot"
                    />
                </template>
            </template>

            <AdSlotBanner
                v-for="slot in footerAdSlots"
                :key="slot.key"
                :slot="slot"
            />
        </motion.div>
    </AnimatePresence>
</template>
