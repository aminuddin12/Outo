<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Bell, CheckCheck, Inbox, X } from '@lucide/vue';
import { AnimatePresence, MotionConfig, motion } from 'motion-v';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useI18n } from '@/composables/useI18n';
import { useNotifications } from '@/composables/useNotifications';
import notificationButtonConfig from '@/configs/ui/notification-button.json';
import { cn } from '@/lib/utils';
import { resolveSlotClasses } from '@/lib/variantConfig';
import type { NotificationEntry } from '@/types';

type Props = {
    items?: NotificationEntry[];
    size?: keyof typeof notificationButtonConfig.variants.size;
    align?: keyof typeof notificationButtonConfig.variants.align;
};

const props = withDefaults(defineProps<Props>(), {
    items: undefined,
    size: 'icon',
    align: 'end',
});

const styles = computed(() =>
    resolveSlotClasses(notificationButtonConfig, {
        size: props.size,
        align: props.align,
    }),
);

const { t } = useI18n();
const isOpen = ref(false);

const {
    notifications,
    unreadCount,
    hasUnread,
    markAsRead,
    markAllAsRead,
    dismissNotification,
    clearAll,
} = useNotifications(props.items);

const triggerLabel = computed<string>(() =>
    unreadCount.value > 0
        ? t('Notifications (:count unread)', { count: unreadCount.value })
        : t('Notifications'),
);

const itemCardClass = (read: boolean): string =>
    cn(styles.value.itemCard, !read ? styles.value.itemCardUnread : undefined);

const itemDotClass = (read: boolean): string =>
    cn(
        styles.value.itemIndicator,
        !read
            ? styles.value.itemIndicatorUnread
            : styles.value.itemIndicatorRead,
    );

const handleNotificationClick = (item: NotificationEntry): void => {
    markAsRead(item.id);
    isOpen.value = false;

    if (item.href) {
        router.visit(item.href);
    }
};
</script>

<template>
    <MotionConfig reduced-motion="user">
        <DropdownMenu v-model:open="isOpen">
            <DropdownMenuTrigger as-child>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :class="styles.trigger"
                    :aria-label="triggerLabel"
                    data-test="header-notification-trigger"
                >
                    <Bell :class="styles.icon" aria-hidden="true" />
                    <AnimatePresence>
                        <motion.span
                            v-if="hasUnread"
                            :initial="{ scale: 0, opacity: 0 }"
                            :animate="{ scale: 1, opacity: 1 }"
                            :exit="{ scale: 0, opacity: 0 }"
                            :transition="{
                                type: 'spring',
                                stiffness: 500,
                                damping: 25,
                            }"
                            :class="styles.unreadDot"
                            aria-hidden="true"
                        />
                    </AnimatePresence>
                    <span :class="styles.srOnly">{{ triggerLabel }}</span>
                </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent :align="props.align" :class="styles.content">
                <motion.div
                    :initial="{ opacity: 0, y: -6, scale: 0.98 }"
                    :animate="{ opacity: 1, y: 0, scale: 1 }"
                    :transition="{ duration: 0.18, ease: 'easeOut' }"
                >
                    <div :class="styles.header">
                        <div :class="styles.headerTitleWrap">
                            <span :class="styles.headerTitle">
                                {{ t('Notifications') }}
                            </span>
                            <Badge v-if="hasUnread" variant="secondary">
                                {{ unreadCount }}
                            </Badge>
                        </div>

                        <div :class="styles.headerActions">
                            <Button
                                v-if="hasUnread"
                                type="button"
                                variant="ghost"
                                size="sm"
                                :class="styles.actionButton"
                                @click="markAllAsRead"
                            >
                                <CheckCheck :class="styles.dismissIcon" />
                                <span>{{ t('Mark all read') }}</span>
                            </Button>
                            <Button
                                v-if="notifications.length > 0"
                                type="button"
                                variant="ghost"
                                size="sm"
                                :class="styles.actionButton"
                                @click="clearAll"
                            >
                                {{ t('Clear') }}
                            </Button>
                        </div>
                    </div>

                    <DropdownMenuSeparator />

                    <div :class="styles.listViewport">
                        <AnimatePresence mode="wait">
                            <motion.div
                                v-if="notifications.length === 0"
                                key="empty"
                                :initial="{ opacity: 0 }"
                                :animate="{ opacity: 1 }"
                                :exit="{ opacity: 0 }"
                                :transition="{ duration: 0.15 }"
                                :class="styles.emptyState"
                            >
                                <Inbox
                                    :class="styles.emptyIcon"
                                    aria-hidden="true"
                                />
                                <span>{{
                                    t('No notifications right now')
                                }}</span>
                            </motion.div>

                            <div v-else key="list" :class="styles.list">
                                <AnimatePresence>
                                    <motion.div
                                        v-for="(item, index) in notifications"
                                        :key="item.id"
                                        :initial="{ opacity: 0, y: 6 }"
                                        :animate="{ opacity: 1, y: 0 }"
                                        :exit="{ opacity: 0, x: 16 }"
                                        :transition="{
                                            delay: index * 0.04,
                                            duration: 0.18,
                                            ease: 'easeOut',
                                        }"
                                        :class="itemCardClass(item.read)"
                                    >
                                        <button
                                            type="button"
                                            :class="styles.itemButton"
                                            @click="
                                                handleNotificationClick(item)
                                            "
                                        >
                                            <span
                                                :class="itemDotClass(item.read)"
                                                aria-hidden="true"
                                            />
                                            <span :class="styles.itemBody">
                                                <span
                                                    :class="styles.itemTopRow"
                                                >
                                                    <span
                                                        :class="
                                                            styles.itemTitle
                                                        "
                                                    >
                                                        {{ item.title }}
                                                    </span>
                                                    <span
                                                        :class="styles.itemTime"
                                                    >
                                                        {{ item.timeAgo }}
                                                    </span>
                                                </span>
                                                <span
                                                    :class="styles.itemMessage"
                                                >
                                                    {{ item.message }}
                                                </span>
                                            </span>
                                        </button>

                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            :class="styles.dismissButton"
                                            :aria-label="
                                                $t('Dismiss :title', {
                                                    title: $t(item.title),
                                                })
                                            "
                                            @click.stop="
                                                dismissNotification(item.id)
                                            "
                                        >
                                            <X
                                                :class="styles.dismissIcon"
                                                aria-hidden="true"
                                            />
                                        </Button>
                                    </motion.div>
                                </AnimatePresence>
                            </div>
                        </AnimatePresence>
                    </div>
                </motion.div>
            </DropdownMenuContent>
        </DropdownMenu>
    </MotionConfig>
</template>
