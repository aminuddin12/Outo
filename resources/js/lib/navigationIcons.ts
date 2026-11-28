import {
    BookOpen,
    Briefcase,
    Building2,
    FileText,
    FolderGit2,
    Globe,
    Image,
    Layers,
    LayoutGrid,
    Newspaper,
    Palette,
    Settings,
    Shield,
    SlidersHorizontal,
    Tags,
    Users,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';

const iconRegistry: Record<string, LucideIcon> = {
    BookOpen,
    Briefcase,
    Building2,
    FileText,
    FolderGit2,
    Globe,
    Image,
    Layers,
    LayoutGrid,
    Newspaper,
    Palette,
    Settings,
    Shield,
    SlidersHorizontal,
    Tags,
    Users,
};

export function resolveNavIcon(
    iconName?: string | null,
): LucideIcon | undefined {
    if (!iconName) {
        return undefined;
    }

    return iconRegistry[iconName];
}
