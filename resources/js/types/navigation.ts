import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    iconName?: string | null;
    isExternal?: boolean;
    children?: NavItem[];
};

export type SharedNavigationItem = {
    title: string;
    href: string;
    iconName: string | null;
    isExternal: boolean;
    children?: SharedNavigationItem[];
};

export type SharedNavGroup = {
    label: string;
    badge?: string | null;
    items: SharedNavigationItem[];
};

export type SharedSubNavigation = {
    title: string;
    description: string;
    ariaLabel: string;
    items: SharedNavigationItem[];
};

export type NavGroup = {
    label: string;
    badge?: string | null;
    items: NavItem[];
};

export type SubNavigationConfig = {
    title: string;
    description: string;
    ariaLabel: string;
    items: NavItem[];
};

export type SharedNavigation = {
    main: SharedNavGroup[];
    footer: SharedNavigationItem[];
    subNavigation: SharedSubNavigation | null;
};
