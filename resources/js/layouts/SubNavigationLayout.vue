<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useNavigation } from '@/composables/useNavigation';
import layoutConfig from '@/configs/settings/layout.json';
import { cn, toUrl } from '@/lib/utils';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { NavItem } from '@/types';

type Props = {
    title?: string;
    description?: string;
    ariaLabel?: string;
    items?: NavItem[];
    width?: keyof typeof layoutConfig.variants.width;
};

const props = withDefaults(defineProps<Props>(), {
    title: undefined,
    description: undefined,
    ariaLabel: undefined,
    items: undefined,
    width: 'default',
});

const styles = computed(() =>
    resolveSlotClasses(layoutConfig, {
        width: props.width,
    }),
);

const { subNavigation } = useNavigation();
const { isCurrentOrParentUrl } = useCurrentUrl();

const resolvedTitle = computed<string>(
    () => props.title ?? subNavigation.value?.title ?? '',
);

const resolvedDescription = computed<string | undefined>(
    () => props.description ?? subNavigation.value?.description ?? undefined,
);

const resolvedAriaLabel = computed<string>(
    () =>
        props.ariaLabel ??
        subNavigation.value?.ariaLabel ??
        'Section navigation',
);

const navItems = computed<NavItem[]>(
    () => props.items ?? subNavigation.value?.items ?? [],
);

const resolveNavButtonClass = (href: NavItem['href']): string =>
    cn(
        styles.value.navButton,
        isCurrentOrParentUrl(href) ? styles.value.navButtonActive : undefined,
    );
</script>

<template>
    <div :class="styles.root">
        <Heading
            v-if="resolvedTitle"
            :title="resolvedTitle"
            :description="resolvedDescription"
        />

        <div :class="styles.container">
            <template v-if="navItems.length > 0">
                <aside :class="styles.sidebar">
                    <nav :class="styles.nav" :aria-label="resolvedAriaLabel">
                        <Button
                            v-for="item in navItems"
                            :key="toUrl(item.href)"
                            variant="ghost"
                            :class="resolveNavButtonClass(item.href)"
                            as-child
                        >
                            <Link :href="item.href">
                                <component
                                    :is="item.icon"
                                    v-if="item.icon"
                                    :class="styles.navIcon"
                                />
                                {{ item.title }}
                            </Link>
                        </Button>
                    </nav>
                </aside>

                <Separator :class="styles.separator" />
            </template>

            <div :class="styles.contentWrapper">
                <section :class="styles.contentSection">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
