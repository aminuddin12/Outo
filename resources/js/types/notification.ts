export type NotificationCategory = 'system' | 'company' | 'cms' | 'security';

export type NotificationEntry = {
    id: string;
    title: string;
    message: string;
    timeAgo: string;
    category: NotificationCategory;
    href?: string;
    read: boolean;
};
