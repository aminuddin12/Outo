<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import { MotionConfig, motion } from 'motion-v';
import { computed } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppLogo from '@/components/AppLogo.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavUser from '@/components/NavUser.vue';
import { Badge } from '@/components/ui/badge';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { Toaster } from '@/components/ui/sonner';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useI18n } from '@/composables/useI18n';
import { useNavigation } from '@/composables/useNavigation';
import { usePublicTelemetry } from '@/composables/usePublicTelemetry';
import sidebarLayoutConfig from '@/configs/app/sidebar-layout.json';
import { resolveSlotClasses } from '@/lib/variantConfig';
import { dashboard } from '@/routes';
import type { BreadcrumbItem, NavItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
    density?: keyof typeof sidebarLayoutConfig.variants.density;
};

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
    density: 'default',
});

const styles = computed(() =>
    resolveSlotClasses(sidebarLayoutConfig, {
        density: props.density,
    }),
);

const page = usePage();
const { locale } = useI18n();
const { mainGroups, footerItems } = useNavigation();
const { isCurrentUrl } = useCurrentUrl();

const telemetrySlug = computed(() => {
    const raw = (page.url || '/dashboard').split('?')[0].replace(/^\//, '');

    return raw || 'dashboard';
});

usePublicTelemetry(telemetrySlug, locale);

const hasActiveChild = (item: NavItem): boolean => {
    if (!item.children || item.children.length === 0) {
        return isCurrentUrl(item.href);
    }

    return (
        isCurrentUrl(item.href) ||
        item.children.some((child) => isCurrentUrl(child.href))
    );
};
</script>

<template>
    <AppShell variant="sidebar">
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" as-child>
                            <Link :href="dashboard()">
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <MotionConfig reduced-motion="user">
                    <motion.div
                        v-for="(group, groupIndex) in mainGroups"
                        :key="group.label"
                        :initial="{ opacity: 0, x: -10 }"
                        :animate="{ opacity: 1, x: 0 }"
                        :transition="{
                            delay: groupIndex * 0.05,
                            duration: 0.22,
                            ease: 'easeOut',
                        }"
                    >
                        <SidebarGroup :class="styles.group">
                            <SidebarGroupLabel :class="styles.groupLabelRow">
                                <span>{{ group.label }}</span>
                                <Badge
                                    v-if="group.badge"
                                    variant="outline"
                                    :class="styles.groupBadge"
                                >
                                    {{ group.badge }}
                                </Badge>
                            </SidebarGroupLabel>
                            <SidebarMenu>
                                <template
                                    v-for="(item, itemIndex) in group.items"
                                    :key="item.title"
                                >
                                    <Collapsible
                                        v-if="
                                            item.children &&
                                            item.children.length > 0
                                        "
                                        as-child
                                        :default-open="hasActiveChild(item)"
                                        :class="styles.collapsibleGroup"
                                    >
                                        <SidebarMenuItem>
                                            <CollapsibleTrigger as-child>
                                                <SidebarMenuButton
                                                    :tooltip="item.title"
                                                    :is-active="
                                                        hasActiveChild(item)
                                                    "
                                                >
                                                    <component
                                                        :is="item.icon"
                                                        v-if="item.icon"
                                                        :class="styles.navIcon"
                                                    />
                                                    <span>{{
                                                        item.title
                                                    }}</span>
                                                    <ChevronRight
                                                        :class="
                                                            styles.chevronIcon
                                                        "
                                                    />
                                                </SidebarMenuButton>
                                            </CollapsibleTrigger>
                                            <CollapsibleContent>
                                                <SidebarMenuSub>
                                                    <SidebarMenuSubItem
                                                        v-for="child in item.children"
                                                        :key="
                                                            child.href.toString()
                                                        "
                                                    >
                                                        <SidebarMenuSubButton
                                                            as-child
                                                            :is-active="
                                                                isCurrentUrl(
                                                                    child.href,
                                                                )
                                                            "
                                                        >
                                                            <Link
                                                                :href="
                                                                    child.href
                                                                "
                                                            >
                                                                <component
                                                                    :is="
                                                                        child.icon
                                                                    "
                                                                    v-if="
                                                                        child.icon
                                                                    "
                                                                    :class="
                                                                        styles.subIcon
                                                                    "
                                                                />
                                                                <span
                                                                    :class="
                                                                        styles.subTitle
                                                                    "
                                                                >
                                                                    {{
                                                                        child.title
                                                                    }}
                                                                </span>
                                                            </Link>
                                                        </SidebarMenuSubButton>
                                                    </SidebarMenuSubItem>
                                                </SidebarMenuSub>
                                            </CollapsibleContent>
                                        </SidebarMenuItem>
                                    </Collapsible>

                                    <SidebarMenuItem v-else>
                                        <motion.div
                                            :initial="{ opacity: 0, x: -8 }"
                                            :animate="{ opacity: 1, x: 0 }"
                                            :transition="{
                                                delay:
                                                    groupIndex * 0.05 +
                                                    itemIndex * 0.03,
                                                duration: 0.18,
                                                ease: 'easeOut',
                                            }"
                                        >
                                            <SidebarMenuButton
                                                as-child
                                                :is-active="
                                                    isCurrentUrl(item.href)
                                                "
                                                :tooltip="item.title"
                                            >
                                                <Link :href="item.href">
                                                    <component
                                                        :is="item.icon"
                                                        v-if="item.icon"
                                                        :class="styles.navIcon"
                                                    />
                                                    <span>{{
                                                        item.title
                                                    }}</span>
                                                </Link>
                                            </SidebarMenuButton>
                                        </motion.div>
                                    </SidebarMenuItem>
                                </template>
                            </SidebarMenu>
                        </SidebarGroup>
                    </motion.div>
                </MotionConfig>
            </SidebarContent>

            <SidebarFooter>
                <NavFooter :items="footerItems" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
        <AppContent variant="sidebar" :class="styles.content">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
        </AppContent>
        <Toaster />
    </AppShell>
</template>
