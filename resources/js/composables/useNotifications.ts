import { computed, ref } from 'vue';
import { useI18n } from '@/composables/useI18n';
import type { NotificationEntry } from '@/types';

const baseNotifications: NotificationEntry[] = [
    {
        id: 'notif-company-profile',
        title: 'Company Profile Ready',
        message:
            'Complete your organization details and logo under Company Settings.',
        timeAgo: 'Just now',
        category: 'company',
        href: '/cp-settings',
        read: false,
    },
    {
        id: 'notif-cms-workspace',
        title: 'CMS Workspace Active',
        message:
            'Pages, Sections, Navigation, Articles & News, Services, and Media Library are ready.',
        timeAgo: '5m ago',
        category: 'cms',
        href: '/cms/pages',
        read: false,
    },
    {
        id: 'notif-security-check',
        title: 'Security Settings Available',
        message: 'Review password, two-factor authentication, and passkeys.',
        timeAgo: '1h ago',
        category: 'security',
        href: '/settings/security',
        read: true,
    },
];

export function useNotifications(initialItems?: NotificationEntry[]) {
    const { t } = useI18n();

    const items = ref<NotificationEntry[]>(
        (initialItems ?? baseNotifications).map((item) => ({ ...item })),
    );

    const notifications = computed<NotificationEntry[]>(() =>
        items.value.map((item) => ({
            ...item,
            title: t(item.title),
            message: t(item.message),
            timeAgo: t(item.timeAgo),
        })),
    );

    const unreadCount = computed<number>(
        () => items.value.filter((item) => !item.read).length,
    );

    const hasUnread = computed<boolean>(() => unreadCount.value > 0);

    const markAsRead = (id: string): void => {
        const target = items.value.find((item) => item.id === id);

        if (target) {
            target.read = true;
        }
    };

    const markAllAsRead = (): void => {
        for (const item of items.value) {
            item.read = true;
        }
    };

    const dismissNotification = (id: string): void => {
        items.value = items.value.filter((item) => item.id !== id);
    };

    const clearAll = (): void => {
        items.value = [];
    };

    return {
        notifications,
        unreadCount,
        hasUnread,
        markAsRead,
        markAllAsRead,
        dismissNotification,
        clearAll,
    };
}
