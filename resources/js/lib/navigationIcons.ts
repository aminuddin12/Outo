import {
    Blocks,
    BookOpen,
    Briefcase,
    Building2,
    Component,
    FileText,
    FolderGit2,
    Globe,
    Image,
    Layers,
    LayoutGrid,
    LayoutTemplate,
    Newspaper,
    Palette,
    PanelTop,
    Settings,
    Shield,
    SlidersHorizontal,
    Tags,
    Users,
    Workflow,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';

const iconRegistry: Record<string, LucideIcon> = {
    Blocks,
    BookOpen,
    Briefcase,
    Building2,
    Component,
    FileText,
    FolderGit2,
    Globe,
    Image,
    Layers,
    LayoutGrid,
    LayoutTemplate,
    Newspaper,
    Palette,
    PanelTop,
    Settings,
    Shield,
    SlidersHorizontal,
    Tags,
    Users,
    Workflow,
};

export function resolveNavIcon(
    iconName?: string | null,
): LucideIcon | undefined {
    if (!iconName) {
        return undefined;
    }

    return iconRegistry[iconName];
}
