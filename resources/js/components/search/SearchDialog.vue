<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { FileText, Search, X } from '@lucide/vue';
import { AnimatePresence, MotionConfig, motion } from 'motion-v';
import type { Component } from 'vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useI18n } from '@/composables/useI18n';
import { useNavigation } from '@/composables/useNavigation';
import searchDialogConfig from '@/configs/ui/search-dialog.json';
import { cn, toUrl } from '@/lib/utils';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { NavItem } from '@/types';

type SearchEntry = {
    id: string;
    title: string;
    href: string;
    group: string;
    icon?: Component;
    isExternal?: boolean;
};

type SearchGroup = {
    label: string;
    items: SearchEntry[];
};

type Props = {
    items?: SearchEntry[];
    triggerWidth?: keyof typeof searchDialogConfig.variants.triggerWidth;
};

const props = withDefaults(defineProps<Props>(), {
    items: undefined,
    triggerWidth: 'compact',
});

const styles = computed(() =>
    resolveSlotClasses(searchDialogConfig, {
        triggerWidth: props.triggerWidth,
    }),
);

const isOpen = ref(false);
const query = ref('');
const activeIndex = ref(0);
const searchInputContainerRef = ref<HTMLElement | null>(null);

const { t } = useI18n();
const { mainGroups, subNavigation } = useNavigation();

const defaultAccountEntries = computed<SearchEntry[]>(() => [
    {
        id: 'settings-profile',
        title: t('Profile settings'),
        href: '/settings/profile',
        group: t('Account Settings'),
    },
    {
        id: 'settings-security',
        title: t('Security settings'),
        href: '/settings/security',
        group: t('Account Settings'),
    },
    {
        id: 'settings-appearance',
        title: t('Appearance settings'),
        href: '/settings/appearance',
        group: t('Account Settings'),
    },
]);

const allEntries = computed<SearchEntry[]>(() => {
    if (props.items) {
        return props.items;
    }

    const entries: SearchEntry[] = [];
    const seenUrls = new Set<string>();

    const pushNavItem = (groupLabel: string, item: NavItem): void => {
        const href = toUrl(item.href);

        if (!href || seenUrls.has(href)) {
            return;
        }

        seenUrls.add(href);
        entries.push({
            id: `${groupLabel}-${href}`,
            title: item.title,
            href,
            group: groupLabel,
            icon: item.icon,
            isExternal: item.isExternal,
        });
    };

    for (const group of mainGroups.value) {
        for (const item of group.items) {
            if (item.children && item.children.length > 0) {
                for (const child of item.children) {
                    pushNavItem(`${group.label} · ${item.title}`, child);
                }
            } else {
                pushNavItem(group.label, item);
            }
        }
    }

    if (subNavigation.value) {
        for (const item of subNavigation.value.items) {
            pushNavItem(subNavigation.value.title, item);
        }
    }

    for (const entry of defaultAccountEntries.value) {
        if (!seenUrls.has(entry.href)) {
            seenUrls.add(entry.href);
            entries.push(entry);
        }
    }

    return entries;
});

const filteredEntries = computed<SearchEntry[]>(() => {
    const keyword = query.value.trim().toLowerCase();

    if (!keyword) {
        return allEntries.value;
    }

    return allEntries.value.filter(
        (entry) =>
            entry.title.toLowerCase().includes(keyword) ||
            entry.group.toLowerCase().includes(keyword) ||
            entry.href.toLowerCase().includes(keyword),
    );
});

const groupedResults = computed<SearchGroup[]>(() => {
    const groups = new Map<string, SearchEntry[]>();

    for (const entry of filteredEntries.value) {
        const list = groups.get(entry.group) ?? [];
        list.push(entry);
        groups.set(entry.group, list);
    }

    return Array.from(groups.entries()).map(([label, items]) => ({
        label,
        items,
    }));
});

const activeEntry = computed<SearchEntry | undefined>(
    () => filteredEntries.value[activeIndex.value],
);

const focusSearchInput = async (): Promise<void> => {
    await nextTick();
    const inputElement =
        searchInputContainerRef.value?.querySelector('input') ?? null;
    inputElement?.focus();
};

const closeDialog = (): void => {
    isOpen.value = false;
};

const clearQuery = (): void => {
    query.value = '';
    activeIndex.value = 0;
    void focusSearchInput();
};

const selectEntry = (entry: SearchEntry): void => {
    closeDialog();

    if (entry.isExternal) {
        window.open(entry.href, '_blank', 'noopener,noreferrer');

        return;
    }

    router.visit(entry.href);
};

const handleSearchKeydown = (event: KeyboardEvent): void => {
    const total = filteredEntries.value.length;

    if (total === 0) {
        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        activeIndex.value = (activeIndex.value + 1) % total;

        return;
    }

    if (event.key === 'ArrowUp') {
        event.preventDefault();
        activeIndex.value = (activeIndex.value - 1 + total) % total;

        return;
    }

    if (event.key === 'Enter' && !event.isComposing) {
        const target = activeEntry.value;

        if (target) {
            event.preventDefault();
            selectEntry(target);
        }
    }
};

const handleGlobalKeydown = (event: KeyboardEvent): void => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        isOpen.value = !isOpen.value;
    }
};

const entryFlatIndex = (entryId: string): number =>
    filteredEntries.value.findIndex((item) => item.id === entryId);

const resolveResultButtonClass = (entryId: string): string =>
    cn(
        styles.value.resultButton,
        activeEntry.value?.id === entryId
            ? styles.value.resultButtonActive
            : undefined,
    );

watch(filteredEntries, () => {
    activeIndex.value = 0;
});

watch(isOpen, (open) => {
    if (open) {
        activeIndex.value = 0;
        void focusSearchInput();
    } else {
        query.value = '';
    }
});

onMounted(() => {
    window.addEventListener('keydown', handleGlobalKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleGlobalKeydown);
});
</script>

<template>
    <MotionConfig reduced-motion="user">
        <Dialog v-model:open="isOpen">
            <DialogTrigger as-child>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :class="styles.trigger"
                    :aria-label="t('Search')"
                    data-test="header-search-trigger"
                >
                    <span :class="styles.triggerInner">
                        <Search
                            :class="styles.triggerIcon"
                            aria-hidden="true"
                        />
                        <span :class="styles.triggerLabel">{{
                            t('Search...')
                        }}</span>
                    </span>
                    <kbd :class="styles.shortcutKbd">⌘K</kbd>
                </Button>
            </DialogTrigger>

            <DialogContent :class="styles.dialogContent">
                <DialogTitle :class="styles.srOnly">{{
                    t('Search')
                }}</DialogTitle>
                <DialogDescription :class="styles.srOnly">
                    {{ t('Search pages, CMS modules, and settings') }}
                </DialogDescription>

                <motion.div
                    :initial="{ opacity: 0, y: -8, scale: 0.98 }"
                    :animate="{ opacity: 1, y: 0, scale: 1 }"
                    :transition="{
                        type: 'spring',
                        stiffness: 420,
                        damping: 32,
                    }"
                >
                    <search>
                        <div
                            ref="searchInputContainerRef"
                            :class="styles.searchBar"
                            @keydown="handleSearchKeydown"
                        >
                            <Search
                                :class="styles.searchIcon"
                                aria-hidden="true"
                            />
                            <Input
                                v-model="query"
                                type="search"
                                aria-label="Search pages and settings"
                                aria-controls="search-dialog-listbox"
                                :aria-activedescendant="
                                    activeEntry
                                        ? `search-item-${activeEntry.id}`
                                        : undefined
                                "
                                autocomplete="off"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                :placeholder="
                                    t('Search pages, CMS, or settings...')
                                "
                                :class="styles.searchInput"
                            />
                            <Button
                                v-if="query"
                                type="button"
                                variant="ghost"
                                size="icon"
                                :class="styles.clearButton"
                                aria-label="Clear search query"
                                @click="clearQuery"
                            >
                                <X
                                    :class="styles.clearIcon"
                                    aria-hidden="true"
                                />
                            </Button>
                        </div>
                    </search>

                    <div
                        id="search-dialog-listbox"
                        role="listbox"
                        aria-label="Search results"
                        :class="styles.resultsContainer"
                    >
                        <AnimatePresence mode="wait">
                            <motion.div
                                v-if="groupedResults.length === 0"
                                key="empty"
                                :initial="{ opacity: 0, y: 4 }"
                                :animate="{ opacity: 1, y: 0 }"
                                :exit="{ opacity: 0, y: -4 }"
                                :transition="{ duration: 0.15 }"
                                :class="styles.emptyState"
                            >
                                {{
                                    t('No results found for ":query".', {
                                        query,
                                    })
                                }}
                            </motion.div>

                            <div v-else key="groups">
                                <motion.div
                                    v-for="(
                                        group, groupIndex
                                    ) in groupedResults"
                                    :key="group.label"
                                    :initial="{ opacity: 0, y: 6 }"
                                    :animate="{ opacity: 1, y: 0 }"
                                    :transition="{
                                        delay: groupIndex * 0.03,
                                        duration: 0.16,
                                        ease: 'easeOut',
                                    }"
                                    :class="styles.groupSection"
                                >
                                    <p :class="styles.groupLabel">
                                        {{ group.label }}
                                    </p>
                                    <div :class="styles.resultList">
                                        <button
                                            v-for="entry in group.items"
                                            :id="`search-item-${entry.id}`"
                                            :key="entry.id"
                                            type="button"
                                            role="option"
                                            :aria-selected="
                                                activeEntry?.id === entry.id
                                            "
                                            :class="
                                                resolveResultButtonClass(
                                                    entry.id,
                                                )
                                            "
                                            @mouseenter="
                                                activeIndex = entryFlatIndex(
                                                    entry.id,
                                                )
                                            "
                                            @click="selectEntry(entry)"
                                        >
                                            <span :class="styles.resultMain">
                                                <component
                                                    :is="entry.icon ?? FileText"
                                                    :class="styles.resultIcon"
                                                    aria-hidden="true"
                                                />
                                                <span
                                                    :class="styles.resultTitle"
                                                >
                                                    {{ entry.title }}
                                                </span>
                                            </span>
                                            <span :class="styles.resultPath">
                                                {{ entry.href }}
                                            </span>
                                        </button>
                                    </div>
                                </motion.div>
                            </div>
                        </AnimatePresence>
                    </div>

                    <div :class="styles.footer">
                        <div :class="styles.footerHints">
                            <span :class="styles.footerHintItem">
                                <kbd :class="styles.footerKbd">↑</kbd>
                                <kbd :class="styles.footerKbd">↓</kbd>
                                <span>{{ t('Navigate') }}</span>
                            </span>
                            <span :class="styles.footerHintItem">
                                <kbd :class="styles.footerKbd">↵</kbd>
                                <span>{{ t('Open') }}</span>
                            </span>
                        </div>
                        <span :class="styles.footerHintItem">
                            <kbd :class="styles.footerKbd">Esc</kbd>
                            <span>{{ t('Close') }}</span>
                        </span>
                    </div>
                </motion.div>
            </DialogContent>
        </Dialog>
    </MotionConfig>
</template>
