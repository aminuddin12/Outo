<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('robots')->default('index,follow');
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image')->nullable();
            $table->json('structured_data')->nullable();
            $table->json('tracking_config')->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('is_nav_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('public_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('public_page_id')->constrained('public_pages')->cascadeOnDelete();
            $table->string('section_key');
            $table->string('type');
            $table->json('payload');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['public_page_id', 'sort_order']);
        });

        Schema::create('public_ad_slots', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('placement')->index();
            $table->string('format')->default('card');
            $table->string('page_slug')->nullable()->index();
            $table->string('badge')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('cta_label')->nullable();
            $table->string('target_url');
            $table->string('image_url')->nullable();
            $table->string('sponsor_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('priority')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedBigInteger('impressions_count')->default(0);
            $table->unsignedBigInteger('clicks_count')->default(0);
            $table->timestamps();
        });

        Schema::create('blocked_ips', function (Blueprint $table): void {
            $table->id();
            $table->string('ip_address')->unique();
            $table->string('reason');
            $table->text('user_agent')->nullable();
            $table->unsignedInteger('hit_count')->default(1);
            $table->boolean('is_permanent')->default(false);
            $table->timestamp('blocked_until')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('public_visit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('page_slug')->index();
            $table->string('resolved_slug');
            $table->string('ip_address')->index();
            $table->string('ip_hash')->index();
            $table->text('user_agent')->nullable();
            $table->text('referer')->nullable();
            $table->boolean('is_bot')->default(false);
            $table->boolean('is_blocked')->default(false);
            $table->string('block_reason')->nullable();
            $table->unsignedSmallInteger('risk_score')->default(0);
            $table->unsignedSmallInteger('status_code')->default(200);
            $table->timestamp('visited_at')->index();
            $table->timestamps();
        });

        $this->seedPermissions();
        $this->seedPublicPagesAndAds();
    }

    public function down(): void
    {
        Schema::dropIfExists('public_visit_logs');
        Schema::dropIfExists('blocked_ips');
        Schema::dropIfExists('public_ad_slots');
        Schema::dropIfExists('public_sections');
        Schema::dropIfExists('public_pages');
    }

    private function seedPermissions(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $now = now();
        $permissions = [
            'cms.view',
            'cms.manage',
            'cms.ads',
            'system.settings',
            'system.security',
            'system.backup',
            'system.activity',
            'users.manage',
        ];

        foreach ($permissions as $permission) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $permission, 'guard_name' => 'web'],
                ['created_at' => $now, 'updated_at' => $now],
            );
        }

        foreach (['admin', 'editor', 'viewer'] as $role) {
            DB::table('roles')->updateOrInsert(
                ['name' => $role, 'guard_name' => 'web'],
                ['created_at' => $now, 'updated_at' => $now],
            );
        }

        $adminRoleId = DB::table('roles')->where('name', 'admin')->where('guard_name', 'web')->value('id');
        $editorRoleId = DB::table('roles')->where('name', 'editor')->where('guard_name', 'web')->value('id');

        if ($adminRoleId !== null) {
            $allPermissionIds = DB::table('permissions')->pluck('id');
            foreach ($allPermissionIds as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $adminRoleId,
                ]);
            }
        }

        if ($editorRoleId !== null) {
            $editorPermissionIds = DB::table('permissions')
                ->whereIn('name', ['cms.view', 'cms.manage', 'cms.ads'])
                ->pluck('id');

            foreach ($editorPermissionIds as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $editorRoleId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function seedPublicPagesAndAds(): void
    {
        $now = now();

        $pages = [
            [
                'slug' => 'home',
                'title' => 'Outo — Modern Digital Platform',
                'description' => 'Build, organize, and publish modular public pages, articles, and services from one unified workspace.',
                'meta_title' => 'Outo — Modern Digital Platform',
                'meta_description' => 'Compose landing pages, reusable sections, editorial articles, and service catalogs with a clean, modular architecture.',
                'meta_keywords' => 'outo, public cms, modular sections, landing pages',
                'is_nav_visible' => true,
                'sort_order' => 1,
                'sections' => [
                    [
                        'section_key' => 'home-hero',
                        'type' => 'hero',
                        'payload' => [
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
                    ],
                    [
                        'section_key' => 'home-features',
                        'type' => 'features',
                        'payload' => [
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
                    ],
                    [
                        'section_key' => 'home-showcase',
                        'type' => 'showcase',
                        'payload' => [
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
                    ],
                    [
                        'section_key' => 'home-articles',
                        'type' => 'articles',
                        'payload' => [
                            'badge' => 'Latest Updates',
                            'heading' => 'News, guides, and stories',
                            'subheading' => 'Fresh insights curated for teams building modern web platforms.',
                            'items' => [
                                ['title' => 'Designing Modular CMS Sections', 'category' => 'Engineering', 'date' => 'Nov 2026', 'excerpt' => 'How single-entry dynamic rendering keeps frontend bundles lean and consistent.', 'href' => '/articles'],
                                ['title' => 'Accessible Navigation & Search Patterns', 'category' => 'Design', 'date' => 'Nov 2026', 'excerpt' => 'Building keyboard-first command dialogs and semantic landmarks for public sites.', 'href' => '/articles'],
                                ['title' => 'Structuring Service Offerings for Clarity', 'category' => 'Product', 'date' => 'Nov 2026', 'excerpt' => 'Organizing capabilities into scannable cards with clear next actions.', 'href' => '/articles'],
                            ],
                        ],
                    ],
                    [
                        'section_key' => 'home-faq',
                        'type' => 'faq',
                        'payload' => [
                            'badge' => 'FAQ',
                            'heading' => 'Common questions',
                            'subheading' => 'Quick answers about how public pages and CMS sections work.',
                            'items' => [
                                ['question' => 'How are public pages structured?', 'answer' => 'Each public URL resolves section blocks on the server and renders them dynamically inside resources/js/pages/public/main.vue.'],
                                ['question' => 'Can sections be reordered or reused across routes?', 'answer' => 'Yes. Any section type in the registry can appear on Home, Services, About, or landing pages in any sequence.'],
                                ['question' => 'Does theme switching persist across pages?', 'answer' => 'Yes. ThemeButton uses useAppearance to persist light, dark, and system preferences in localStorage and cookies.'],
                            ],
                        ],
                    ],
                    [
                        'section_key' => 'home-cta',
                        'type' => 'cta',
                        'payload' => [
                            'badge' => 'Get Started',
                            'heading' => 'Ready to launch your next public page?',
                            'subheading' => 'Explore our service offerings or sign in to configure your workspace and CMS modules.',
                            'primaryAction' => ['label' => 'Contact Us', 'href' => '/contact'],
                            'secondaryAction' => ['label' => 'Explore Services', 'href' => '/services'],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'promo',
                'title' => 'Promo & Seasonal Offers',
                'description' => 'Featured campaign landing page with exclusive offers, bundled services, and launch incentives.',
                'meta_title' => 'Special Promo Offers — Outo',
                'meta_description' => 'Unlock seasonal campaign packages and modular CMS implementation bundles.',
                'meta_keywords' => 'promo, campaign, special offer, outo',
                'is_nav_visible' => true,
                'sort_order' => 2,
                'sections' => [
                    [
                        'section_key' => 'promo-hero',
                        'type' => 'hero',
                        'payload' => [
                            'badge' => 'Limited Campaign',
                            'heading' => 'Launch your public CMS storefront with seasonal onboarding credits',
                            'subheading' => 'Set /promo as your default landing route anytime and showcase time-boxed campaigns without touching frontend code.',
                            'primaryAction' => ['label' => 'Claim Campaign Offer', 'href' => '/contact'],
                            'secondaryAction' => ['label' => 'Explore Services', 'href' => '/services'],
                            'media' => [
                                'title' => 'Campaign Showcase',
                                'caption' => 'Dynamic campaign hero controlled via PublicCmsSettings',
                                'badge' => 'Promo',
                                'ratio' => 'video',
                                'src' => null,
                                'alt' => 'Campaign hero preview',
                            ],
                        ],
                    ],
                    [
                        'section_key' => 'promo-features',
                        'type' => 'features',
                        'payload' => [
                            'badge' => 'Included Perks',
                            'heading' => 'What comes inside this seasonal release',
                            'subheading' => 'SEO metadata, visitor telemetry, anti-bot shielding, and managed ad slots out of the box.',
                            'items' => [
                                ['title' => 'Dynamic Root Routing', 'badge' => 'Default Entry', 'description' => 'Switch root URL (/) between /home and /promo instantly from system settings.'],
                                ['title' => 'SEO & Sitemap Automation', 'badge' => 'SEO', 'description' => 'Automated XML sitemap generation, OpenGraph tags, and structured data.'],
                                ['title' => 'Anti-Bot & Anti-DDoS', 'badge' => 'Protection', 'description' => 'Shield public campaign traffic from automated scrapers and request floods.'],
                            ],
                        ],
                    ],
                    [
                        'section_key' => 'promo-cta',
                        'type' => 'cta',
                        'payload' => [
                            'badge' => 'Act Now',
                            'heading' => 'Activate your campaign landing page today',
                            'subheading' => 'Manage sections, ad slots, and default landing paths cleanly via the v1 API.',
                            'primaryAction' => ['label' => 'Contact Sales', 'href' => '/contact'],
                            'secondaryAction' => ['label' => 'View Home Page', 'href' => '/home'],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'services',
                'title' => 'Services',
                'description' => 'Modular solutions designed to accelerate digital publishing and workspace automation.',
                'meta_title' => 'Services — Outo',
                'meta_description' => 'Structured services tailored for growing teams and modular digital platforms.',
                'meta_keywords' => 'services, cms architecture, design system, automation',
                'is_nav_visible' => true,
                'sort_order' => 3,
                'sections' => [
                    [
                        'section_key' => 'services-hero',
                        'type' => 'hero',
                        'payload' => [
                            'badge' => 'Services',
                            'heading' => 'Structured services tailored for growing teams',
                            'subheading' => 'From modular CMS architecture to automated publishing workflows, explore how we help teams ship faster.',
                            'primaryAction' => ['label' => 'Request Consultation', 'href' => '/contact'],
                            'secondaryAction' => ['label' => 'Back to Home', 'href' => '/home'],
                            'media' => [
                                'title' => 'Service Delivery Framework',
                                'caption' => 'Transparent scopes, measurable milestones, and reliable support',
                                'badge' => 'Catalog',
                                'ratio' => 'video',
                                'src' => null,
                                'alt' => 'Service delivery framework preview',
                            ],
                        ],
                    ],
                    [
                        'section_key' => 'services-grid',
                        'type' => 'features',
                        'payload' => [
                            'badge' => 'Offerings',
                            'heading' => 'Core service capabilities',
                            'subheading' => 'Every engagement combines clean engineering with accessible user interfaces.',
                            'items' => [
                                ['title' => 'Public Web Architecture', 'badge' => 'CMS', 'description' => 'Fast, SEO-ready public pages powered by reusable section blocks.'],
                                ['title' => 'Design System Integration', 'badge' => 'UI System', 'description' => 'Variant-driven JSON configs and accessible UI primitives.'],
                                ['title' => 'Workflow Automation', 'badge' => 'Automation', 'description' => 'Scheduled publishing, asset optimization, and webhook integrations.'],
                            ],
                        ],
                    ],
                    [
                        'section_key' => 'services-cta',
                        'type' => 'cta',
                        'payload' => [
                            'badge' => 'Next Step',
                            'heading' => 'Need a custom capability for your organization?',
                            'subheading' => 'Reach out to discuss timelines, architecture, and deployment options.',
                            'primaryAction' => ['label' => 'Contact Team', 'href' => '/contact'],
                            'secondaryAction' => ['label' => 'Read Articles', 'href' => '/articles'],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'articles',
                'title' => 'Articles & News',
                'description' => 'Updates, technical deep-dives, and product stories from our team.',
                'meta_title' => 'Articles & News — Outo',
                'meta_description' => 'Filter by topic to explore engineering notes, design systems, and platform updates.',
                'meta_keywords' => 'articles, news, blog, engineering, design',
                'is_nav_visible' => true,
                'sort_order' => 4,
                'sections' => [
                    [
                        'section_key' => 'articles-feed',
                        'type' => 'articles',
                        'payload' => [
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
                    ],
                    [
                        'section_key' => 'articles-cta',
                        'type' => 'cta',
                        'payload' => [
                            'badge' => 'Stay Connected',
                            'heading' => 'Want to collaborate or learn more?',
                            'subheading' => 'Explore our services or get in touch directly with our team.',
                            'primaryAction' => ['label' => 'Contact Us', 'href' => '/contact'],
                            'secondaryAction' => ['label' => 'View Services', 'href' => '/services'],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'about',
                'title' => 'About',
                'description' => 'Learn about our mission, engineering standards, and modular platform philosophy.',
                'meta_title' => 'About — Outo',
                'meta_description' => 'Built for clarity, maintainability, and speed.',
                'meta_keywords' => 'about, mission, architecture, principles',
                'is_nav_visible' => true,
                'sort_order' => 5,
                'sections' => [
                    [
                        'section_key' => 'about-showcase',
                        'type' => 'showcase',
                        'payload' => [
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
                    ],
                    [
                        'section_key' => 'about-faq',
                        'type' => 'faq',
                        'payload' => [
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
            ],
            [
                'slug' => 'contact',
                'title' => 'Contact',
                'description' => 'Connect with our team for inquiries, partnerships, and platform onboarding.',
                'meta_title' => 'Contact — Outo',
                'meta_description' => 'Let us help structure your digital workspace.',
                'meta_keywords' => 'contact, support, onboarding, inquiries',
                'is_nav_visible' => true,
                'sort_order' => 6,
                'sections' => [
                    [
                        'section_key' => 'contact-hero',
                        'type' => 'hero',
                        'payload' => [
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
                    ],
                    [
                        'section_key' => 'contact-channels',
                        'type' => 'features',
                        'payload' => [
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
            ],
        ];

        foreach ($pages as $pageData) {
            $sections = $pageData['sections'];
            unset($pageData['sections']);

            $pageId = DB::table('public_pages')->insertGetId([
                'slug' => $pageData['slug'],
                'title' => $pageData['title'],
                'description' => $pageData['description'],
                'meta_title' => $pageData['meta_title'],
                'meta_description' => $pageData['meta_description'],
                'meta_keywords' => $pageData['meta_keywords'],
                'canonical_url' => null,
                'robots' => 'index,follow',
                'og_title' => $pageData['meta_title'],
                'og_description' => $pageData['meta_description'],
                'og_image' => null,
                'structured_data' => null,
                'tracking_config' => null,
                'is_published' => true,
                'is_nav_visible' => $pageData['is_nav_visible'],
                'sort_order' => $pageData['sort_order'],
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($sections as $index => $section) {
                DB::table('public_sections')->insert([
                    'public_page_id' => $pageId,
                    'section_key' => $section['section_key'],
                    'type' => $section['type'],
                    'payload' => json_encode($section['payload'], JSON_THROW_ON_ERROR),
                    'sort_order' => $index + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $adSlots = [
            [
                'key' => 'global-header-sponsor',
                'name' => 'Global Top Sponsor Banner',
                'placement' => 'header_banner',
                'format' => 'banner',
                'page_slug' => null,
                'badge' => 'Sponsored',
                'title' => 'Automate your publishing pipeline with Outo Cloud',
                'description' => 'Zero-downtime public pages, scheduled backups, and edge protection included.',
                'cta_label' => 'Explore Promo',
                'target_url' => '/promo',
                'image_url' => null,
                'sponsor_name' => 'Outo Cloud',
                'is_active' => true,
                'priority' => 10,
                'starts_at' => null,
                'ends_at' => null,
                'impressions_count' => 0,
                'clicks_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'inline-services-promo',
                'name' => 'Inline Services Promotion Card',
                'placement' => 'between_sections',
                'format' => 'card',
                'page_slug' => null,
                'badge' => 'Featured Partner',
                'title' => 'Need dedicated SEO & DDoS hardening for your launch?',
                'description' => 'Pair custom ad placements, analytics tags, and rate-limited shielding on any public slug.',
                'cta_label' => 'See Offerings',
                'target_url' => '/services',
                'image_url' => null,
                'sponsor_name' => 'Outo Security Suite',
                'is_active' => true,
                'priority' => 20,
                'starts_at' => null,
                'ends_at' => null,
                'impressions_count' => 0,
                'clicks_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('public_ad_slots')->insert($adSlots);
    }
};
