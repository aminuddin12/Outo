import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { resolveNavIcon } from '@/lib/navigationIcons';
import type {
    NavGroup,
    NavItem,
    SharedNavigationItem,
    SubNavigationConfig,
} from '@/types';

const mapItem = (item: SharedNavigationItem): NavItem => ({
    title: item.title,
    href: item.href,
    icon: resolveNavIcon(item.iconName),
    iconName: item.iconName,
    isExternal: item.isExternal,
});

export function useNavigation() {
    const page = usePage();

    const mainGroups = computed<NavGroup[]>(() => {
        const groups = page.props.navigation?.main ?? [];

        return groups.map((group) => ({
            label: group.label,
            badge: group.badge ?? null,
            items: group.items.map(mapItem),
        }));
    });

    const footerItems = computed<NavItem[]>(() => {
        const items = page.props.navigation?.footer ?? [];

        return items.map(mapItem);
    });

    const subNavigation = computed<SubNavigationConfig | null>(() => {
        const current = page.props.navigation?.subNavigation;

        if (!current) {
            return null;
        }

        return {
            title: current.title,
            description: current.description,
            ariaLabel: current.ariaLabel,
            items: current.items.map(mapItem),
        };
    });

    return {
        mainGroups,
        footerItems,
        subNavigation,
    };
}
