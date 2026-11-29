<?php

namespace App\Services;

use App\Services\Main\MainDataCatalogService;
use App\Services\Main\SystemBannerEvaluatorService;

class MainPanelService
{
    public function __construct(
        private readonly MainDataCatalogService $dataCatalogService,
        private readonly SystemBannerEvaluatorService $bannerEvaluatorService,
    ) {}

    public function findSection(string $section): ?array
    {
        $definition = $this->sections()[$section] ?? null;

        if ($definition === null) {
            return null;
        }

        $definition['systemBanners'] = $this->bannerEvaluatorService->evaluateForSection($section);
        $definition['dataSources'] = $this->dataCatalogService->build();

        return $definition;
    }

    public function sections(): array
    {
        return [
            'pages' => [
                'slug' => 'pages',
                'title' => 'Pages',
                'description' => 'Manage authenticated application pages, route bindings, and active layouts.',
                'href' => '/main/pages',
                'badge' => 'Auth Page Builder',
                'layoutVariant' => 'pages',
                'highlights' => [
                    [
                        'title' => 'Active Auth Pages',
                        'value' => '14',
                        'change' => '+3 this week',
                        'badge' => 'Published',
                        'tooltipTitle' => 'Authenticated Pages',
                        'tooltipDescription' => 'Pages protected by session middleware and rendered inside Main Panel.',
                    ],
                    [
                        'title' => 'Assigned Layouts',
                        'value' => '5',
                        'change' => '100% mapped',
                        'badge' => 'Layouts',
                        'tooltipTitle' => 'Layout Coverage',
                        'tooltipDescription' => 'Every authenticated page maps to a layout inside components/main/layouts.',
                    ],
                    [
                        'title' => 'Module Attachments',
                        'value' => '28',
                        'change' => '4 active types',
                        'badge' => 'Connected',
                        'tooltipTitle' => 'Attached Modules',
                        'tooltipDescription' => 'Charts, data tables, and interactive widgets bound to page sections.',
                    ],
                ],
                'chart' => [
                    'title' => 'Page Traffic & Engagement',
                    'description' => 'Monthly authenticated visits across core workspace pages.',
                    'unit' => 'visits',
                    'tooltipText' => 'Aggregated route visits over the current 30-day cycle.',
                    'series' => [
                        ['label' => 'Dashboard', 'value' => 1420, 'percentage' => 92, 'tone' => 'chart-1'],
                        ['label' => 'Company Settings', 'value' => 980, 'percentage' => 68, 'tone' => 'chart-2'],
                        ['label' => 'Main Pages', 'value' => 860, 'percentage' => 58, 'tone' => 'chart-3'],
                        ['label' => 'Automation', 'value' => 640, 'percentage' => 44, 'tone' => 'chart-4'],
                        ['label' => 'Modules', 'value' => 510, 'percentage' => 35, 'tone' => 'chart-5'],
                    ],
                ],
                'table' => [
                    'caption' => 'Authenticated pages directory',
                    'columns' => ['Page', 'Route', 'Layout', 'Status', 'Updated'],
                    'rows' => [
                        ['id' => 'pg-1', 'name' => 'Workspace Overview', 'meta' => '/dashboard', 'category' => 'Split Analytics', 'status' => 'Published', 'statusTone' => 'default', 'updated' => '2h ago', 'hint' => 'Default landing view after sign-in'],
                        ['id' => 'pg-2', 'name' => 'Company Settings', 'meta' => '/cp-settings', 'category' => 'SubNavigation', 'status' => 'Published', 'statusTone' => 'default', 'updated' => '1d ago', 'hint' => 'Organization identity and billing profile'],
                        ['id' => 'pg-3', 'name' => 'Operations Hub', 'meta' => '/main/pages', 'category' => 'Pages Layout', 'status' => 'Active', 'statusTone' => 'secondary', 'updated' => 'Just now', 'hint' => 'Dynamic page directory and routing table'],
                        ['id' => 'pg-4', 'name' => 'Workflow Monitor', 'meta' => '/main/automation', 'category' => 'Automation Board', 'status' => 'Draft', 'statusTone' => 'outline', 'updated' => '3d ago', 'hint' => 'Background job triggers and pipeline states'],
                    ],
                ],
                'cards' => [
                    ['title' => 'Route Protection', 'description' => 'All Main Panel views require authenticated session validation.', 'badge' => 'Auth Guard'],
                    ['title' => 'Single-Page Renderer', 'description' => 'One Inertia page entry dynamically switches section layouts.', 'badge' => 'main.vue'],
                ],
            ],
            'layouts' => [
                'slug' => 'layouts',
                'title' => 'Layouts',
                'description' => 'Configure structural shells, slot arrangements, and responsive containers for auth pages.',
                'href' => '/main/layouts',
                'badge' => 'Layout Registry',
                'layoutVariant' => 'layouts',
                'highlights' => [
                    [
                        'title' => 'Registered Shells',
                        'value' => '5',
                        'change' => 'All active',
                        'badge' => 'Templates',
                        'tooltipTitle' => 'Section Shell Variants',
                        'tooltipDescription' => 'Distinct <main> layout components rendered inside resources/js/pages/main/main.vue.',
                    ],
                    [
                        'title' => 'JSON Config Schemas',
                        'value' => '100%',
                        'change' => 'Variant-driven',
                        'badge' => 'Tokens',
                        'tooltipTitle' => 'JSON Styling Coverage',
                        'tooltipDescription' => 'Spacing, grid tracks, and container surfaces controlled via JSON configs.',
                    ],
                    [
                        'title' => 'Responsive Breakpoints',
                        'value' => '3',
                        'change' => 'sm / md / lg',
                        'badge' => 'Adaptive',
                        'tooltipTitle' => 'Adaptive Containers',
                        'tooltipDescription' => 'Container queries and responsive CSS grids prevent horizontal overflow.',
                    ],
                ],
                'chart' => [
                    'title' => 'Layout Adoption by Page Count',
                    'description' => 'Distribution of authenticated pages using each main layout shell.',
                    'unit' => 'pages',
                    'tooltipText' => 'Counts how many registered routes reference each layout component.',
                    'series' => [
                        ['label' => 'PagesLayout', 'value' => 6, 'percentage' => 88, 'tone' => 'chart-1'],
                        ['label' => 'LayoutsGrid', 'value' => 4, 'percentage' => 62, 'tone' => 'chart-2'],
                        ['label' => 'ModulesBoard', 'value' => 4, 'percentage' => 58, 'tone' => 'chart-3'],
                        ['label' => 'AutomationFlow', 'value' => 3, 'percentage' => 45, 'tone' => 'chart-4'],
                        ['label' => 'ComponentsDeck', 'value' => 2, 'percentage' => 30, 'tone' => 'chart-5'],
                    ],
                ],
                'table' => [
                    'caption' => 'Registered main layout shells',
                    'columns' => ['Layout Name', 'Component', 'Columns', 'Status', 'Updated'],
                    'rows' => [
                        ['id' => 'ly-1', 'name' => 'Pages Overview Shell', 'meta' => 'PagesSectionLayout', 'category' => '3 KPI + Split', 'status' => 'Active', 'statusTone' => 'default', 'updated' => '1h ago', 'hint' => 'Combines metric cards, chart, and directory table'],
                        ['id' => 'ly-2', 'name' => 'Layout Blueprint Grid', 'meta' => 'LayoutsSectionLayout', 'category' => 'Blueprint + Table', 'status' => 'Active', 'statusTone' => 'default', 'updated' => '4h ago', 'hint' => 'Displays visual slot previews alongside adoption stats'],
                        ['id' => 'ly-3', 'name' => 'Modules Registry Shell', 'meta' => 'ModulesSectionLayout', 'category' => 'Catalog + Chart', 'status' => 'Active', 'statusTone' => 'secondary', 'updated' => '2d ago', 'hint' => 'Paired cards with module performance metrics'],
                        ['id' => 'ly-4', 'name' => 'Automation Pipeline Shell', 'meta' => 'AutomationSectionLayout', 'category' => 'Flow + Logs', 'status' => 'Active', 'statusTone' => 'secondary', 'updated' => '5d ago', 'hint' => 'Highlights triggers, run throughput, and event table'],
                    ],
                ],
                'cards' => [
                    ['title' => 'PagesSectionLayout', 'description' => 'Top KPI cards with tooltips paired with chart and searchable directory table.', 'badge' => '3-Column + Split'],
                    ['title' => 'LayoutsSectionLayout', 'description' => 'Visual blueprint cards showcasing header, aside, and main content slots.', 'badge' => 'Blueprint Grid'],
                    ['title' => 'AutomationSectionLayout', 'description' => 'Workflow status strips, execution volume chart, and live run history.', 'badge' => 'Pipeline View'],
                ],
            ],
            'modules' => [
                'slug' => 'modules',
                'title' => 'Modules',
                'description' => 'Enable, inspect, and arrange functional feature modules attached to authenticated pages.',
                'href' => '/main/modules',
                'badge' => 'Feature Modules',
                'layoutVariant' => 'modules',
                'highlights' => [
                    [
                        'title' => 'Enabled Modules',
                        'value' => '8',
                        'change' => '0 errors',
                        'badge' => 'Healthy',
                        'tooltipTitle' => 'Runtime Module Status',
                        'tooltipDescription' => 'All registered UI and service modules passed health checks.',
                    ],
                    [
                        'title' => 'Shared Widgets',
                        'value' => '12',
                        'change' => 'Charts & Tables',
                        'badge' => 'Reusable',
                        'tooltipTitle' => 'Widget Instances',
                        'tooltipDescription' => 'Charts, responsive tables, and info tooltips mounted across routes.',
                    ],
                    [
                        'title' => 'Avg Render Budget',
                        'value' => '18ms',
                        'change' => 'Compositor-safe',
                        'badge' => 'Fast',
                        'tooltipTitle' => 'Client Render Time',
                        'tooltipDescription' => 'Measured frame render duration with reduced-motion support.',
                    ],
                ],
                'chart' => [
                    'title' => 'Module Utilization',
                    'description' => 'Active mount frequency of each reusable module category.',
                    'unit' => 'mounts',
                    'tooltipText' => 'Reflects active component instances across Main Panel and CMS views.',
                    'series' => [
                        ['label' => 'Data Tables', 'value' => 24, 'percentage' => 94, 'tone' => 'chart-1'],
                        ['label' => 'Bar Charts', 'value' => 18, 'percentage' => 74, 'tone' => 'chart-2'],
                        ['label' => 'Info Tooltips', 'value' => 31, 'percentage' => 100, 'tone' => 'chart-3'],
                        ['label' => 'Search Modal', 'value' => 12, 'percentage' => 52, 'tone' => 'chart-4'],
                        ['label' => 'Notifiers', 'value' => 9, 'percentage' => 38, 'tone' => 'chart-5'],
                    ],
                ],
                'table' => [
                    'caption' => 'Installed workspace modules',
                    'columns' => ['Module', 'Namespace', 'Category', 'State', 'Updated'],
                    'rows' => [
                        ['id' => 'md-1', 'name' => 'MetricBarChart', 'meta' => 'main/charts', 'category' => 'Visualization', 'status' => 'Enabled', 'statusTone' => 'default', 'updated' => 'Today', 'hint' => 'Responsive CSS/SVG bar chart with theme tokens'],
                        ['id' => 'md-2', 'name' => 'SectionDataTable', 'meta' => 'main/tables', 'category' => 'Data Grid', 'status' => 'Enabled', 'statusTone' => 'default', 'updated' => 'Today', 'hint' => 'Filterable table with sticky headers and row selection'],
                        ['id' => 'md-3', 'name' => 'InfoTooltip', 'meta' => 'main/tooltip', 'category' => 'Guidance', 'status' => 'Enabled', 'statusTone' => 'default', 'updated' => 'Today', 'hint' => 'Accessible hover and focus tooltip trigger'],
                        ['id' => 'md-4', 'name' => 'SearchDialog', 'meta' => 'components/search', 'category' => 'Navigation', 'status' => 'Enabled', 'statusTone' => 'secondary', 'updated' => '1d ago', 'hint' => 'Keyboard-accessible command palette'],
                    ],
                ],
                'cards' => [
                    ['title' => 'Charts Suite', 'description' => 'Bar and distribution charts backed by Tailwind CSS theme variables.', 'badge' => 'main/charts'],
                    ['title' => 'Tables Suite', 'description' => 'Accessible tables with search, status filtering, and sticky headers.', 'badge' => 'main/tables'],
                    ['title' => 'Tooltip Suite', 'description' => 'Contextual metric hints built on Reka UI Tooltip primitives.', 'badge' => 'main/tooltip'],
                    ['title' => 'Layout Suite', 'description' => 'Section shells coordinating header, charts, and tables inside <main>.', 'badge' => 'main/layouts'],
                ],
            ],
            'automation' => [
                'slug' => 'automation',
                'title' => 'Automation',
                'description' => 'Configure automated page triggers, scheduled publishing tasks, and webhook pipelines.',
                'href' => '/main/automation',
                'badge' => 'Pipelines',
                'layoutVariant' => 'automation',
                'highlights' => [
                    [
                        'title' => 'Active Workflows',
                        'value' => '6',
                        'change' => '2 scheduled',
                        'badge' => 'Running',
                        'tooltipTitle' => 'Workflow Rules',
                        'tooltipDescription' => 'Automated triggers syncing page updates, notifications, and cache.',
                    ],
                    [
                        'title' => 'Runs (24h)',
                        'value' => '312',
                        'change' => '99.4% success',
                        'badge' => 'Reliable',
                        'tooltipTitle' => 'Execution Success Rate',
                        'tooltipDescription' => 'Percentage of automated tasks completing without retries.',
                    ],
                    [
                        'title' => 'Queued Jobs',
                        'value' => '2',
                        'change' => 'Avg 420ms',
                        'badge' => 'Queue',
                        'tooltipTitle' => 'Pending Queue Depth',
                        'tooltipDescription' => 'Background tasks currently awaiting worker execution.',
                    ],
                ],
                'chart' => [
                    'title' => 'Automation Executions by Trigger',
                    'description' => 'Daily task throughput categorized by page and content event triggers.',
                    'unit' => 'runs',
                    'tooltipText' => 'Completed workflow executions over the past 24 hours.',
                    'series' => [
                        ['label' => 'Page Publish', 'value' => 118, 'percentage' => 90, 'tone' => 'chart-1'],
                        ['label' => 'Media Optimize', 'value' => 84, 'percentage' => 68, 'tone' => 'chart-2'],
                        ['label' => 'Cache Warmup', 'value' => 62, 'percentage' => 52, 'tone' => 'chart-3'],
                        ['label' => 'Webhook Sync', 'value' => 34, 'percentage' => 32, 'tone' => 'chart-4'],
                        ['label' => 'Digest Alert', 'value' => 14, 'percentage' => 18, 'tone' => 'chart-5'],
                    ],
                ],
                'table' => [
                    'caption' => 'Recent automation pipeline runs',
                    'columns' => ['Workflow', 'Trigger', 'Target', 'Result', 'Executed'],
                    'rows' => [
                        ['id' => 'au-1', 'name' => 'Sitemap Rebuild', 'meta' => 'On Page Publish', 'category' => 'Public CMS', 'status' => 'Completed', 'statusTone' => 'default', 'updated' => '12m ago', 'hint' => 'Regenerates public sitemap XML after page edits'],
                        ['id' => 'au-2', 'name' => 'Logo Thumbnail Sync', 'meta' => 'On Upload', 'category' => 'Company Profile', 'status' => 'Completed', 'statusTone' => 'default', 'updated' => '45m ago', 'hint' => 'Optimizes uploaded brand images in public storage'],
                        ['id' => 'au-3', 'name' => 'Scheduled Post Check', 'meta' => 'Every 15m', 'category' => 'Articles & News', 'status' => 'Queued', 'statusTone' => 'secondary', 'updated' => '2m ago', 'hint' => 'Publishes scheduled articles when timestamp arrives'],
                        ['id' => 'au-4', 'name' => 'Webhook Dispatch', 'meta' => 'On Section Save', 'category' => 'Main Panel', 'status' => 'Paused', 'statusTone' => 'outline', 'updated' => '1d ago', 'hint' => 'Sends signed payload to configured external endpoint'],
                    ],
                ],
                'cards' => [
                    ['title' => 'Event Triggers', 'description' => 'React automatically when pages, sections, or company settings change.', 'badge' => 'Real-time'],
                    ['title' => 'Scheduled Jobs', 'description' => 'Run recurring publishing checks and cache warmups on cron intervals.', 'badge' => 'Cron Ready'],
                ],
            ],
            'components' => [
                'slug' => 'components',
                'title' => 'Components',
                'description' => 'Inspect reusable UI blocks, interactive widgets, and section primitives powering Main Panel.',
                'href' => '/main/components',
                'badge' => 'UI Catalog',
                'layoutVariant' => 'components',
                'highlights' => [
                    [
                        'title' => 'UI Primitives',
                        'value' => '24',
                        'change' => 'Reka UI + Tailwind',
                        'badge' => 'Core UI',
                        'tooltipTitle' => 'Base UI Components',
                        'tooltipDescription' => 'Atomic primitives inside resources/js/components/ui consumed by Main Panel.',
                    ],
                    [
                        'title' => 'Main Blocks',
                        'value' => '8',
                        'change' => '4 folders',
                        'badge' => 'Composed',
                        'tooltipTitle' => 'Composed Feature Blocks',
                        'tooltipDescription' => 'Charts, tables, tooltips, and layouts built on top of ui primitives.',
                    ],
                    [
                        'title' => 'A11y Compliance',
                        'value' => '100%',
                        'change' => 'ARIA + Keyboard',
                        'badge' => 'Verified',
                        'tooltipTitle' => 'Accessibility Readiness',
                        'tooltipDescription' => 'Semantic landmarks, table captions, tooltips, and reduced-motion support.',
                    ],
                ],
                'chart' => [
                    'title' => 'Component Reuse Across Sections',
                    'description' => 'Frequency of shared UI component composition per Main Panel area.',
                    'unit' => 'refs',
                    'tooltipText' => 'Counts imports of UI primitives across charts, tables, tooltips, and layouts.',
                    'series' => [
                        ['label' => 'Card', 'value' => 32, 'percentage' => 96, 'tone' => 'chart-1'],
                        ['label' => 'Badge', 'value' => 27, 'percentage' => 82, 'tone' => 'chart-2'],
                        ['label' => 'Button', 'value' => 22, 'percentage' => 68, 'tone' => 'chart-3'],
                        ['label' => 'Tooltip', 'value' => 16, 'percentage' => 50, 'tone' => 'chart-4'],
                        ['label' => 'Select / Input', 'value' => 14, 'percentage' => 44, 'tone' => 'chart-5'],
                    ],
                ],
                'table' => [
                    'caption' => 'Main Panel component inventory',
                    'columns' => ['Component', 'Folder', 'UI Primitives', 'Status', 'Updated'],
                    'rows' => [
                        ['id' => 'cp-1', 'name' => 'MetricBarChart', 'meta' => 'main/charts', 'category' => 'Card, Badge', 'status' => 'Stable', 'statusTone' => 'default', 'updated' => 'Today', 'hint' => 'Animated bar visualization with theme tokens'],
                        ['id' => 'cp-2', 'name' => 'SectionDataTable', 'meta' => 'main/tables', 'category' => 'Card, Input, Select, Checkbox', 'status' => 'Stable', 'statusTone' => 'default', 'updated' => 'Today', 'hint' => 'Accessible responsive data table'],
                        ['id' => 'cp-3', 'name' => 'InfoTooltip', 'meta' => 'main/tooltip', 'category' => 'Tooltip, Button', 'status' => 'Stable', 'statusTone' => 'default', 'updated' => 'Today', 'hint' => 'Keyboard & pointer contextual help'],
                        ['id' => 'cp-4', 'name' => 'Layout Shells (x5)', 'meta' => 'main/layouts', 'category' => 'Card, Badge, Button', 'status' => 'Stable', 'statusTone' => 'secondary', 'updated' => 'Today', 'hint' => 'Per-section <main> structural renderers'],
                    ],
                ],
                'cards' => [
                    ['title' => 'Card & Badge Driven', 'description' => 'Built strictly from @/components/ui primitives without custom CSS hacks.', 'badge' => 'UI System'],
                    ['title' => 'JSON Variant Schemas', 'description' => 'Styling decoupled into JSON configuration schemas for clean theming.', 'badge' => 'JSON Tokens'],
                ],
            ],
        ];
    }
}
