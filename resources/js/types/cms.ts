export type CmsSummaryCard = {
    title: string;
    subtitle: string;
    badge: string;
};

export type CmsWorkspaceLayoutType = 'table' | 'blocks' | 'grid';

export type CmsWorkspace = {
    title: string;
    description: string;
    layoutType: CmsWorkspaceLayoutType;
    columns: string[];
    rowCount: number;
};

export type CmsModuleData = {
    slug: string;
    title: string;
    description: string;
    href: string;
    primaryActionLabel: string;
    summaryCards: CmsSummaryCard[];
    workspace: CmsWorkspace;
};
