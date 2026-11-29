<?php

namespace App\Services;

use App\Models\CompanyProfile;
use Illuminate\Http\Request;

class PublicPageService
{
    public function findPage(string $slug, Request $request): ?array
    {
        $pages = $this->pages($request);

        return $pages[$slug] ?? null;
    }

    public function siteMetadata(Request $request): array
    {
        $user = $request->user();
        $company = $user !== null ? CompanyProfile::forUser($user)->first() : null;
        $brandName = $company?->company_name ?: config('app.name', 'Outo');

        return [
            'brandName' => $brandName,
            'tagline' => 'Modular Content & Operations Platform',
            'navItems' => [
                ['title' => 'Home', 'href' => '/', 'description' => 'Overview and platform highlights'],
                ['title' => 'Services', 'href' => '/services', 'description' => 'Solutions and service packages'],
                ['title' => 'Articles', 'href' => '/articles', 'description' => 'News, engineering blog, and guides'],
                ['title' => 'About', 'href' => '/about', 'description' => 'Mission, architecture, and team values'],
                ['title' => 'Contact', 'href' => '/contact', 'description' => 'Get in touch with our team'],
            ],
            'footerColumns' => [
                [
                    'title' => 'Public Pages',
                    'links' => [
                        ['title' => 'Home', 'href' => '/'],
                        ['title' => 'Services', 'href' => '/services'],
                        ['title' => 'Articles', 'href' => '/articles'],
                    ],
                ],
                [
                    'title' => 'Company',
                    'links' => [
                        ['title' => 'About', 'href' => '/about'],
                        ['title' => 'Contact', 'href' => '/contact'],
                    ],
                ],
                [
                    'title' => 'Workspace',
                    'links' => [
                        ['title' => 'Sign In', 'href' => '/login'],
                        ['title' => 'Create Account', 'href' => '/register'],
                    ],
                ],
            ],
            'copyright' => '© '.date('Y').' '.$brandName.'. All rights reserved.',
        ];
    }

    private function pages(Request $request): array
    {
        $site = $this->siteMetadata($request);
        $brandName = $site['brandName'];

        return [
            'home' => [
                'slug' => 'home',
                'title' => $brandName.' — Modern Digital Platform',
                'description' => 'Build, organize, and publish modular public pages, articles, and services from one unified workspace.',
                'sections' => [
                    [
                        'id' => 'home-hero',
                        'type' => 'hero',
                        'badge' => 'Public CMS',
                        'heading' => 'Ship dynamic public experiences without rebuilding pages from scratch',
                        'subheading' => 'Compose landing pages, reusable sections, editorial articles, and service catalogs with a clean, modular architecture.',
                        'primaryAction' => ['label' => 'Explore Services', 'href' => '/services'],
                        'secondaryAction' => ['label' => 'Read Articles', 'href' => '/articles'],
                        'media' => [
                            'title' => 'Modular Section Composer',
                            'caption' => 'Dynamic blocks rendered through a single public entry page',
                            'badge' => 'Live Architecture',
                            'ratio' => 'video',
                            'src' => null,
                            'alt' => 'Modular section composer preview',
                        ],
                    ],
                    [
                        'id' => 'home-features',
                        'type' => 'features',
                        'badge' => 'Capabilities',
                        'heading' => 'Everything you need to run public content',
                        'subheading' => 'Structured blocks designed for clarity, speed, and consistent brand presentation.',
                        'items' => [
                            ['title' => 'Composable Pages', 'badge' => 'Pages', 'description' => 'Assemble hero banners, feature grids, showcases, and CTAs in any order.'],
                            ['title' => 'Editorial Publishing', 'badge' => 'Articles & News', 'description' => 'Share product announcements, engineering notes, and customer stories.'],
                            ['title' => 'Service Catalogs', 'badge' => 'Services', 'description' => 'Present structured offerings, deliverables, and packages clearly.'],
                            ['title' => 'Media Management', 'badge' => 'Media Library', 'description' => 'Consistent aspect ratios, responsive frames, and accessible alt text.'],
                            ['title' => 'Instant Search', 'badge' => '⌘K Search', 'description' => 'Help visitors jump straight to services, articles, and key pages.'],
                            ['title' => 'Adaptive Theme', 'badge' => 'Light & Dark', 'description' => 'Automatic light, dark, and system theme switching built into the navbar.'],
                        ],
                    ],
                    [
                        'id' => 'home-showcase',
                        'type' => 'showcase',
                        'badge' => 'Architecture',
                        'heading' => 'One public entry page, unlimited dynamic layouts',
                        'subheading' => 'Every public route passes structured section blocks into public/main.vue so pages evolve effortlessly.',
                        'highlights' => [
                            ['label' => 'Single Page Entry', 'detail' => 'resources/js/pages/public/main.vue'],
                            ['label' => 'Dedicated CMS Shell', 'detail' => 'CmsLayout, CmsNavBar, and CmsFooter'],
                            ['label' => 'Reusable Section Registry', 'detail' => 'Typed blocks inside components/cms/section'],
                        ],
                        'action' => ['label' => 'Learn About Us', 'href' => '/about'],
                        'media' => [
                            'title' => 'Public Layout Blueprint',
                            'caption' => 'Navbar, dynamic section stack, and multi-column footer',
                            'badge' => 'Responsive',
                            'ratio' => 'wide',
                            'src' => null,
                            'alt' => 'Public layout blueprint preview',
                        ],
                    ],
                    [
                        'id' => 'home-articles',
                        'type' => 'articles',
                        'badge' => 'Latest Updates',
                        'heading' => 'News, guides, and stories',
                        'subheading' => 'Fresh insights curated for teams building modern web platforms.',
                        'items' => [
                            ['title' => 'Designing Modular CMS Sections', 'category' => 'Engineering', 'date' => 'Nov 2026', 'excerpt' => 'How single-entry dynamic rendering keeps frontend bundles lean and consistent.', 'href' => '/articles'],
                            ['title' => 'Accessible Navigation & Search Patterns', 'category' => 'Design', 'date' => 'Nov 2026', 'excerpt' => 'Building keyboard-first command dialogs and semantic landmarks for public sites.', 'href' => '/articles'],
                            ['title' => 'Structuring Service Offerings for Clarity', 'category' => 'Product', 'date' => 'Nov 2026', 'excerpt' => 'Organizing capabilities into scannable cards with clear next actions.', 'href' => '/articles'],
                        ],
                    ],
                    [
                        'id' => 'home-faq',
                        'type' => 'faq',
                        'badge' => 'FAQ',
                        'heading' => 'Common questions',
                        'subheading' => 'Quick answers about how public pages and CMS sections work.',
                        'items' => [
                            ['question' => 'How are public pages structured?', 'answer' => 'Each public URL resolves section blocks on the server and renders them dynamically inside resources/js/pages/public/main.vue.'],
                            ['question' => 'Can sections be reordered or reused across routes?', 'answer' => 'Yes. Any section type in the registry can appear on Home, Services, About, or landing pages in any sequence.'],
                            ['question' => 'Does theme switching persist across pages?', 'answer' => 'Yes. ThemeButton uses useAppearance to persist light, dark, and system preferences in localStorage and cookies.'],
                        ],
                    ],
                    [
                        'id' => 'home-cta',
                        'type' => 'cta',
                        'badge' => 'Get Started',
                        'heading' => 'Ready to launch your next public page?',
                        'subheading' => 'Explore our service offerings or sign in to configure your workspace and CMS modules.',
                        'primaryAction' => ['label' => 'Contact Us', 'href' => '/contact'],
                        'secondaryAction' => ['label' => 'Explore Services', 'href' => '/services'],
                    ],
                ],
            ],
            'services' => [
                'slug' => 'services',
                'title' => 'Services',
                'description' => 'Modular solutions designed to accelerate digital publishing and workspace automation.',
                'sections' => [
                    [
                        'id' => 'services-hero',
                        'type' => 'hero',
                        'badge' => 'Services',
                        'heading' => 'Structured services tailored for growing teams',
                        'subheading' => 'From modular CMS architecture to automated publishing workflows, explore how we help teams ship faster.',
                        'primaryAction' => ['label' => 'Request Consultation', 'href' => '/contact'],
                        'secondaryAction' => ['label' => 'Back to Home', 'href' => '/'],
                        'media' => [
                            'title' => 'Service Delivery Framework',
                            'caption' => 'Transparent scopes, measurable milestones, and reliable support',
                            'badge' => 'Catalog',
                            'ratio' => 'video',
                            'src' => null,
                            'alt' => 'Service delivery framework preview',
                        ],
                    ],
                    [
                        'id' => 'services-grid',
                        'type' => 'features',
                        'badge' => 'Offerings',
                        'heading' => 'Core service capabilities',
                        'subheading' => 'Every engagement combines clean engineering with accessible user interfaces.',
                        'items' => [
                            ['title' => 'Public Web Architecture', 'badge' => 'CMS', 'description' => 'Fast, SEO-ready public pages powered by reusable section blocks.'],
                            ['title' => 'Design System Integration', 'badge' => 'UI System', 'description' => 'Variant-driven JSON configs and accessible UI primitives.'],
                            ['title' => 'Workflow Automation', 'badge' => 'Automation', 'description' => 'Scheduled publishing, asset optimization, and webhook integrations.'],
                        ],
                    ],
                    [
                        'id' => 'services-cta',
                        'type' => 'cta',
                        'badge' => 'Next Step',
                        'heading' => 'Need a custom capability for your organization?',
                        'subheading' => 'Reach out to discuss timelines, architecture, and deployment options.',
                        'primaryAction' => ['label' => 'Contact Team', 'href' => '/contact'],
                        'secondaryAction' => ['label' => 'Read Articles', 'href' => '/articles'],
                    ],
                ],
            ],
            'articles' => [
                'slug' => 'articles',
                'title' => 'Articles & News',
                'description' => 'Updates, technical deep-dives, and product stories from our team.',
                'sections' => [
                    [
                        'id' => 'articles-feed',
                        'type' => 'articles',
                        'badge' => 'Editorial',
                        'heading' => 'Articles, Blog & Company News',
                        'subheading' => 'Filter by topic to explore engineering notes, design systems, and platform updates.',
                        'items' => [
                            ['title' => 'Designing Modular CMS Sections', 'category' => 'Engineering', 'date' => 'Nov 2026', 'excerpt' => 'How single-entry dynamic rendering keeps frontend bundles lean and consistent.', 'href' => '/articles'],
                            ['title' => 'Accessible Navigation & Search Patterns', 'category' => 'Design', 'date' => 'Nov 2026', 'excerpt' => 'Building keyboard-first command dialogs and semantic landmarks for public sites.', 'href' => '/articles'],
                            ['title' => 'Structuring Service Offerings for Clarity', 'category' => 'Product', 'date' => 'Nov 2026', 'excerpt' => 'Organizing capabilities into scannable cards with clear next actions.', 'href' => '/articles'],
                            ['title' => 'Compositor-Safe Motion with Reduced Motion Support', 'category' => 'Engineering', 'date' => 'Nov 2026', 'excerpt' => 'Delivering smooth UI transitions while respecting user accessibility preferences.', 'href' => '/articles'],
                            ['title' => 'Context-Scoped Navigation Payloads', 'category' => 'Security', 'date' => 'Nov 2026', 'excerpt' => 'Preventing internal route metadata leakage on public-facing pages.', 'href' => '/articles'],
                            ['title' => 'Scaling Multi-Section Public Pages', 'category' => 'Product', 'date' => 'Nov 2026', 'excerpt' => 'Pairing server-driven schemas with reusable Vue section registries.', 'href' => '/articles'],
                        ],
                    ],
                    [
                        'id' => 'articles-cta',
                        'type' => 'cta',
                        'badge' => 'Stay Connected',
                        'heading' => 'Want to collaborate or learn more?',
                        'subheading' => 'Explore our services or get in touch directly with our team.',
                        'primaryAction' => ['label' => 'Contact Us', 'href' => '/contact'],
                        'secondaryAction' => ['label' => 'View Services', 'href' => '/services'],
                    ],
                ],
            ],
            'about' => [
                'slug' => 'about',
                'title' => 'About',
                'description' => 'Learn about our mission, engineering standards, and modular platform philosophy.',
                'sections' => [
                    [
                        'id' => 'about-showcase',
                        'type' => 'showcase',
                        'badge' => 'About Us',
                        'heading' => 'Built for clarity, maintainability, and speed',
                        'subheading' => 'We design software where public storytelling and internal operations live cleanly side by side.',
                        'highlights' => [
                            ['label' => 'Clean Separation', 'detail' => 'Public CMS pages stay decoupled from authenticated panels'],
                            ['label' => 'Accessible by Default', 'detail' => 'Semantic landmarks, keyboard navigation, and theme parity'],
                            ['label' => 'Variant-Driven UI', 'detail' => 'Consistent spacing, typography, and component behavior'],
                        ],
                        'action' => ['label' => 'Explore Services', 'href' => '/services'],
                        'media' => [
                            'title' => 'Platform Architecture',
                            'caption' => 'Public CMS and Main Panel unified under one cohesive stack',
                            'badge' => 'Overview',
                            'ratio' => 'wide',
                            'src' => null,
                            'alt' => 'Platform architecture overview',
                        ],
                    ],
                    [
                        'id' => 'about-faq',
                        'type' => 'faq',
                        'badge' => 'Principles',
                        'heading' => 'How we build',
                        'subheading' => 'Core principles guiding every release.',
                        'items' => [
                            ['question' => 'Why use a single public entry page?', 'answer' => 'A unified public/main.vue entry eliminates duplicated page boilerplate while keeping each route uniquely composed via sections.'],
                            ['question' => 'How is public data separated from private workspace data?', 'answer' => 'Public controllers only serialize curated public metadata and never expose authenticated navigation or internal identifiers.'],
                        ],
                    ],
                ],
            ],
            'contact' => [
                'slug' => 'contact',
                'title' => 'Contact',
                'description' => 'Connect with our team for inquiries, partnerships, and platform onboarding.',
                'sections' => [
                    [
                        'id' => 'contact-hero',
                        'type' => 'hero',
                        'badge' => 'Contact',
                        'heading' => 'Let us help structure your digital workspace',
                        'subheading' => 'Whether you are launching public CMS pages or configuring internal operations, our team is ready to assist.',
                        'primaryAction' => ['label' => 'Sign In to Workspace', 'href' => '/login'],
                        'secondaryAction' => ['label' => 'Browse Services', 'href' => '/services'],
                        'media' => [
                            'title' => 'Direct Onboarding Support',
                            'caption' => 'Fast response times and tailored guidance',
                            'badge' => 'Support',
                            'ratio' => 'video',
                            'src' => null,
                            'alt' => 'Onboarding support preview',
                        ],
                    ],
                    [
                        'id' => 'contact-channels',
                        'type' => 'features',
                        'badge' => 'Channels',
                        'heading' => 'Ways to reach us',
                        'subheading' => 'Choose the channel that best fits your inquiry.',
                        'items' => [
                            ['title' => 'General Inquiries', 'badge' => 'Email', 'description' => 'Questions about platform features, public CMS pages, and onboarding.'],
                            ['title' => 'Technical Support', 'badge' => 'Support', 'description' => 'Guidance on layout schemas, sections, and deployment setup.'],
                            ['title' => 'Partnerships', 'badge' => 'Business', 'description' => 'Collaborations, custom modules, and enterprise implementations.'],
                        ],
                    ],
                ],
            ],
        ];
    }
}
