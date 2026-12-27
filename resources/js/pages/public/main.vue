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
import type {
    PublicAdSlot,
    PublicPageData,
    PublicSiteMetadata,
    PublicSectionType,
} from '@/types';

type Props = {
    page: PublicPageData;
    rhythm?: keyof typeof pageConfig.variants.rhythm;
    site?: PublicSiteMetadata;
};

const props = withDefaults(defineProps<Props>(), {
    rhythm: 'default',
    site: undefined,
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
            <header v-if="props.site" class="mb-12">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <img
                                v-if="props.site.logoUrl"
                                :src="props.site.logoUrl"
                                :alt="props.site.brandName"
                                class="h-8 w-auto"
                            />
                            <div>
                                <h1 class="text-xl font-bold leading-tight">
                                    {{ props.site.brandName }}
                                </h1>
                                <p v-if="props.site.tagline" class="text-sm text-muted-foreground">
                                    {{ props.site.tagline }}
                                </p>
                            </div>
                        </div>
                        <nav class="flex items-center gap-6 text-sm font-medium">
                            <a
                                v-for="item in props.site.navItems"
                                :key="item.id ?? item.href"
                                :href="item.href"
                                :class="[
                                    'transition-colors hover:text-foreground/80',
                                    item.openInNewTab ? 'text-muted-foreground' : '',
                                ]"
                                :target="item.openInNewTab ? '_blank' : undefined"
                                :rel="item.openInNewTab ? 'noopener noreferrer' : undefined"
                            >
                                {{ item.title }}
                            </a>
                        </nav>
                    </div>
                </div>
            </header>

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

            <footer v-if="props.site" class="mt-16 pt-12 border-t border-border">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="grid gap-8 lg:grid-cols-3 mb-8">
                        <div v-for="column in props.site.footerColumns" :key="column.id ?? column.title">
                            <h3 class="text-sm font-semibold uppercase tracking-wider text-muted-foreground mb-4">
                                {{ column.title }}
                            </h3>
                            <ul class="space-y-2 text-sm text-muted-foreground">
                                <li
                                    v-for="link in column.links"
                                    :key="link.id ?? link.href"
                                >
                                    <a
                                        :href="link.href"
                                        class="hover:text-foreground transition-colors"
                                        :target="link.openInNewTab ? '_blank' : undefined"
                                        :rel="link.openInNewTab ? 'noopener noreferrer' : undefined"
                                    >
                                        {{ link.title }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="border-t border-border pt-8 flex flex-col items-center gap-2 sm:flex-row sm:justify-between">
                        <p class="text-sm text-muted-foreground">
                            {{ props.site.copyright }}
                        </p>
                    </div>
                </div>
            </footer>
        </motion.div>
    </AnimatePresence>
</template>
