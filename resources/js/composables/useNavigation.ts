import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from '@/composables/useI18n';
import { resolveNavIcon } from '@/lib/navigationIcons';
import type {
    NavGroup,
    NavItem,
    SharedNavigationItem,
    SubNavigationConfig,
} from '@/types';

export function useNavigation() {
    const page = usePage();
    const { t } = useI18n();

    const mapItem = (item: SharedNavigationItem): NavItem => ({
        title: t(item.title),
        href: item.href,
        icon: resolveNavIcon(item.iconName),
        iconName: item.iconName,
        isExternal: item.isExternal,
        children: item.children?.map(mapItem) ?? [],
    });

    const mainGroups = computed<NavGroup[]>(() => {
        const groups = page.props.navigation?.main ?? [];

        return groups.map((group) => ({
            label: t(group.label),
            badge: group.badge ? t(group.badge) : null,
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
            title: t(current.title),
            description: current.description ? t(current.description) : '',
            ariaLabel: t(current.ariaLabel),
            items: current.items.map(mapItem),
        };
    });

    return {
        mainGroups,
        footerItems,
        subNavigation,
    };
}
