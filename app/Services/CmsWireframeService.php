<?php

namespace App\Services;

class CmsWireframeService
{
    public function findModule(string $module): ?array
    {
        return $this->modules()[$module] ?? null;
    }

    public function modules(): array
    {
        return [
            'pages' => [
                'slug' => 'pages',
                'title' => 'Pages',
                'description' => 'Structure and publish static pages, landing pages, and page-level SEO settings.',
                'href' => '/cms/pages',
                'primaryActionLabel' => 'New Page',
                'summaryCards' => [
                    [
                        'title' => 'Published Pages',
                        'subtitle' => 'Home, About, Contact & campaign landing pages',
                        'badge' => 'Live Slot',
                    ],
                    [
                        'title' => 'Page Hierarchy & Slugs',
                        'subtitle' => 'URL routing, parent pages & navigation placement',
                        'badge' => 'Routing',
                    ],
                    [
                        'title' => 'SEO & OpenGraph',
                        'subtitle' => 'Meta titles, descriptions & social preview cards',
                        'badge' => 'Metadata',
                    ],
                ],
                'workspace' => [
                    'title' => 'Pages Directory Wireframe',
                    'description' => 'Manage page entries, URL slugs, template assignments, and publish status.',
                    'layoutType' => 'table',
                    'columns' => ['Page Title', 'Slug', 'Template', 'Status', 'Updated'],
                    'rowCount' => 5,
                ],
            ],
            'sections' => [
                'slug' => 'sections',
                'title' => 'Sections',
                'description' => 'Design reusable content blocks such as heroes, feature grids, testimonials, and banners.',
                'href' => '/cms/sections',
                'primaryActionLabel' => 'New Section',
                'summaryCards' => [
                    [
                        'title' => 'Hero & Header Blocks',
                        'subtitle' => 'Primary banners, headlines & call-to-action layouts',
                        'badge' => 'Layout Block',
                    ],
                    [
                        'title' => 'Feature & CTA Modules',
                        'subtitle' => 'Reusable grid sections linked across multiple pages',
                        'badge' => 'Reusable',
                    ],
                    [
                        'title' => 'Global Partials',
                        'subtitle' => 'Shared announcement bars, footers & contact blocks',
                        'badge' => 'Shared',
                    ],
                ],
                'workspace' => [
                    'title' => 'Section Blocks Builder Wireframe',
                    'description' => 'Preview modular layout slots, ordering rules, and page bindings.',
                    'layoutType' => 'blocks',
                    'columns' => ['Hero Banner', 'Value Proposition', 'Service Highlights', 'CTA Strip'],
                    'rowCount' => 4,
                ],
            ],
            'articles' => [
                'slug' => 'articles',
                'title' => 'Articles & News',
                'description' => 'Publish company news, blog stories, and long-form editorial articles from one workspace.',
                'href' => '/cms/articles',
                'primaryActionLabel' => 'New Post',
                'summaryCards' => [
                    [
                        'title' => 'News & Announcements',
                        'subtitle' => 'Press releases, product updates & company milestones',
                        'badge' => 'News',
                    ],
                    [
                        'title' => 'Blog & Stories',
                        'subtitle' => 'Engineering notes, culture posts & customer stories',
                        'badge' => 'Blog',
                    ],
                    [
                        'title' => 'Editorial Articles',
                        'subtitle' => 'In-depth guides, whitepapers & scheduled drafts',
                        'badge' => 'Articles',
                    ],
                ],
                'workspace' => [
                    'title' => 'Editorial Feed Wireframe',
                    'description' => 'Unified index for News, Blog, and Articles with channel filters and publish states.',
                    'layoutType' => 'table',
                    'columns' => ['Headline', 'Channel', 'Category', 'Author', 'Publish Date'],
                    'rowCount' => 5,
                ],
            ],
            'services' => [
                'slug' => 'services',
                'title' => 'Services',
                'description' => 'Organize service offerings, capability highlights, pricing tiers, and inquiry CTAs.',
                'href' => '/cms/services',
                'primaryActionLabel' => 'Add Service',
                'summaryCards' => [
                    [
                        'title' => 'Service Catalog',
                        'subtitle' => 'Core offerings, descriptions & deliverables list',
                        'badge' => 'Catalog',
                    ],
                    [
                        'title' => 'Featured Services',
                        'subtitle' => 'Highlighted services pinned to the homepage',
                        'badge' => 'Featured',
                    ],
                    [
                        'title' => 'Packages & Inquiries',
                        'subtitle' => 'Service tiers, scope badges & lead conversion links',
                        'badge' => 'Packages',
                    ],
                ],
                'workspace' => [
                    'title' => 'Services Catalog Wireframe',
                    'description' => 'Arrange service cards, icons, deliverables, and display ordering.',
                    'layoutType' => 'grid',
                    'columns' => ['Core Service', 'Delivery Scope', 'Pricing Tier', 'Visibility'],
                    'rowCount' => 6,
                ],
            ],
            'media' => [
                'slug' => 'media',
                'title' => 'Media Library',
                'description' => 'Store and organize images, brand assets, videos, and downloadable documents.',
                'href' => '/cms/media',
                'primaryActionLabel' => 'Upload Media',
                'summaryCards' => [
                    [
                        'title' => 'Images & Graphics',
                        'subtitle' => 'Hero photos, thumbnails, SVG icons & WebP assets',
                        'badge' => 'Images',
                    ],
                    [
                        'title' => 'Documents & PDFs',
                        'subtitle' => 'Company profiles, brochures & downloadable kits',
                        'badge' => 'Files',
                    ],
                    [
                        'title' => 'Alt Text & Folders',
                        'subtitle' => 'Accessibility descriptions & folder organization',
                        'badge' => 'Metadata',
                    ],
                ],
                'workspace' => [
                    'title' => 'Asset Gallery Wireframe',
                    'description' => 'Visual grid for media thumbnails, file formats, dimensions, and asset picker.',
                    'layoutType' => 'grid',
                    'columns' => ['Preview', 'Filename', 'Dimensions', 'Used In'],
                    'rowCount' => 6,
                ],
            ],
            'taxonomies' => [
                'slug' => 'taxonomies',
                'title' => 'Categories & Tags',
                'description' => 'Manage hierarchical categories and tags shared across articles, news, and services.',
                'href' => '/cms/taxonomies',
                'primaryActionLabel' => 'New Taxonomy',
                'summaryCards' => [
                    [
                        'title' => 'Content Categories',
                        'subtitle' => 'Primary topic groups for navigation & filtering',
                        'badge' => 'Hierarchy',
                    ],
                    [
                        'title' => 'Editorial Tags',
                        'subtitle' => 'Cross-cutting labels connecting related posts',
                        'badge' => 'Labels',
                    ],
                    [
                        'title' => 'Archive Slugs',
                        'subtitle' => 'SEO-friendly taxonomy URLs and item counts',
                        'badge' => 'Archives',
                    ],
                ],
                'workspace' => [
                    'title' => 'Taxonomy Directory Wireframe',
                    'description' => 'Manage categories, parent-child relationships, tags, and linked content counts.',
                    'layoutType' => 'table',
                    'columns' => ['Name', 'Type', 'Slug', 'Linked Items'],
                    'rowCount' => 5,
                ],
            ],
        ];
    }
}
