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
        Schema::create('cms_navigations', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('scope', 32)->default('combined');
            $table->string('brand_name')->nullable();
            $table->string('tagline')->nullable();
            $table->string('logo_url')->nullable();
            $table->json('nav_items')->nullable();
            $table->json('cta_actions')->nullable();
            $table->json('footer_columns')->nullable();
            $table->string('copyright_text')->nullable();
            $table->string('style_variant', 32)->default('default');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_layout_configs', function (Blueprint $table): void {
            $table->id();
            $table->string('module_key', 64)->unique();
            $table->unsignedTinyInteger('kpi_columns_mobile')->default(2);
            $table->unsignedTinyInteger('kpi_columns_desktop')->default(4);
            $table->string('density', 32)->default('comfortable');
            $table->string('surface_variant', 32)->default('elevated');
            $table->boolean('show_tabs')->default(true);
            $table->string('default_view_mode', 32)->default('table');
            $table->json('visible_kpis')->nullable();
            $table->json('visible_columns')->nullable();
            $table->string('public_rhythm', 32)->default('default');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('public_pages', function (Blueprint $table): void {
            $table->foreignId('header_navigation_id')
                ->nullable()
                ->after('sort_order')
                ->constrained('cms_navigations')
                ->nullOnDelete();
            $table->foreignId('footer_navigation_id')
                ->nullable()
                ->after('header_navigation_id')
                ->constrained('cms_navigations')
                ->nullOnDelete();
        });

        $this->seedSuperadminPermissionAndRole();
        $this->seedNavigationMenuItems();
        $this->seedDefaultNavigations();
        $this->seedDefaultLayoutConfigs();
    }

    public function down(): void
    {
        DB::table('navigation_items')
            ->whereIn('href', ['/cms/navigation', '/cp-settings/cms-layout'])
            ->delete();

        Schema::table('public_pages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('footer_navigation_id');
            $table->dropConstrainedForeignId('header_navigation_id');
        });

        Schema::dropIfExists('cms_layout_configs');
        Schema::dropIfExists('cms_navigations');
    }

    private function seedSuperadminPermissionAndRole(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $now = now();

        DB::table('permissions')->updateOrInsert(
            ['name' => 'cms.layout.manage', 'guard_name' => 'web'],
            ['created_at' => $now, 'updated_at' => $now],
        );

        DB::table('roles')->updateOrInsert(
            ['name' => 'superadmin', 'guard_name' => 'web'],
            ['created_at' => $now, 'updated_at' => $now],
        );

        $superadminRoleId = DB::table('roles')
            ->where('name', 'superadmin')
            ->where('guard_name', 'web')
            ->value('id');

        if ($superadminRoleId !== null) {
            $permissionIds = DB::table('permissions')->where('guard_name', 'web')->pluck('id');
            foreach ($permissionIds as $permissionId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $superadminRoleId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function seedNavigationMenuItems(): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        $now = now();

        DB::table('navigation_items')->insert([
            [
                'section' => 'main',
                'section_title' => null,
                'section_description' => null,
                'route_prefix' => 'cms',
                'group_key' => 'content_management_service',
                'group_label' => 'CMS',
                'group_badge' => 'Public',
                'group_order' => 2,
                'title' => 'Navigation',
                'href' => '/cms/navigation',
                'icon' => 'Navigation',
                'is_external' => false,
                'permission' => null,
                'is_active' => true,
                'sort_order' => 7,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'section' => 'main',
                'section_title' => null,
                'section_description' => null,
                'route_prefix' => null,
                'group_key' => 'site_configuration',
                'group_label' => 'Site Configuration',
                'group_badge' => null,
                'group_order' => 4,
                'title' => 'CMS Layout',
                'href' => '/cp-settings/cms-layout',
                'icon' => 'LayoutGrid',
                'is_external' => false,
                'permission' => 'cms.layout.manage',
                'is_active' => true,
                'sort_order' => 9,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'section' => 'cp_settings',
                'section_title' => 'Site Configuration',
                'section_description' => 'Manage your company profile and site-wide configuration',
                'route_prefix' => 'cp-settings',
                'group_key' => 'site_configuration',
                'group_label' => 'Site Configuration',
                'group_badge' => null,
                'group_order' => 1,
                'title' => 'CMS Layout',
                'href' => '/cp-settings/cms-layout',
                'icon' => 'LayoutGrid',
                'is_external' => false,
                'permission' => 'cms.layout.manage',
                'is_active' => true,
                'sort_order' => 9,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    private function seedDefaultNavigations(): void
    {
        $now = now();

        DB::table('cms_navigations')->insert([
            [
                'name' => 'Default Public Navigation',
                'slug' => 'default-public',
                'scope' => 'combined',
                'brand_name' => 'Outo',
                'tagline' => 'Modular Content & Operations Platform',
                'logo_url' => null,
                'nav_items' => json_encode([
                    ['id' => 'nav-home', 'title' => 'Home', 'href' => '/', 'description' => 'Landing overview', 'badge' => null, 'openInNewTab' => false],
                    ['id' => 'nav-services', 'title' => 'Services', 'href' => '/services', 'description' => 'Platform capabilities', 'badge' => null, 'openInNewTab' => false],
                    ['id' => 'nav-articles', 'title' => 'Articles', 'href' => '/articles', 'description' => 'News & engineering blog', 'badge' => null, 'openInNewTab' => false],
                    ['id' => 'nav-promo', 'title' => 'Promo', 'href' => '/promo', 'description' => 'Featured launch campaign', 'badge' => 'New', 'openInNewTab' => false],
                    ['id' => 'nav-contact', 'title' => 'Contact', 'href' => '/contact', 'description' => 'Reach our team', 'badge' => null, 'openInNewTab' => false],
                ], JSON_THROW_ON_ERROR),
                'cta_actions' => json_encode([
                    ['label' => 'Get Started', 'href' => '/promo', 'variant' => 'default'],
                ], JSON_THROW_ON_ERROR),
                'footer_columns' => json_encode([
                    [
                        'id' => 'col-pages',
                        'title' => 'Public Pages',
                        'links' => [
                            ['title' => 'Home', 'href' => '/'],
                            ['title' => 'Services', 'href' => '/services'],
                            ['title' => 'Articles', 'href' => '/articles'],
                        ],
                    ],
                    [
                        'id' => 'col-company',
                        'title' => 'Company',
                        'links' => [
                            ['title' => 'About', 'href' => '/about'],
                            ['title' => 'Contact', 'href' => '/contact'],
                            ['title' => 'Promo', 'href' => '/promo'],
                        ],
                    ],
                    [
                        'id' => 'col-workspace',
                        'title' => 'Workspace',
                        'links' => [
                            ['title' => 'Sign In', 'href' => '/login'],
                            ['title' => 'Create Account', 'href' => '/register'],
                        ],
                    ],
                ], JSON_THROW_ON_ERROR),
                'copyright_text' => '© '.date('Y').' Outo. All rights reserved.',
                'style_variant' => 'default',
                'is_default' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Campaign Minimal Header & Footer',
                'slug' => 'campaign-minimal',
                'scope' => 'combined',
                'brand_name' => 'Outo Launch',
                'tagline' => 'Focused Campaign Experience',
                'logo_url' => null,
                'nav_items' => json_encode([
                    ['id' => 'nav-offer', 'title' => 'Launch Offer', 'href' => '/promo', 'description' => 'Special release pricing', 'badge' => 'Hot', 'openInNewTab' => false],
                    ['id' => 'nav-features', 'title' => 'Capabilities', 'href' => '/services', 'description' => 'What is included', 'badge' => null, 'openInNewTab' => false],
                ], JSON_THROW_ON_ERROR),
                'cta_actions' => json_encode([
                    ['label' => 'Claim Offer', 'href' => '/contact', 'variant' => 'default'],
                ], JSON_THROW_ON_ERROR),
                'footer_columns' => json_encode([
                    [
                        'id' => 'col-campaign',
                        'title' => 'Campaign',
                        'links' => [
                            ['title' => 'Overview', 'href' => '/promo'],
                            ['title' => 'Talk to Sales', 'href' => '/contact'],
                        ],
                    ],
                ], JSON_THROW_ON_ERROR),
                'copyright_text' => '© '.date('Y').' Outo Launch Campaign.',
                'style_variant' => 'minimal',
                'is_default' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    private function seedDefaultLayoutConfigs(): void
    {
        $now = now();

        $modules = [
            ['module_key' => 'pages', 'show_tabs' => true, 'default_view_mode' => 'table', 'visible_columns' => ['title', 'slug', 'navigation', 'status', 'updated_at']],
            ['module_key' => 'sections', 'show_tabs' => false, 'default_view_mode' => 'builder', 'visible_columns' => ['section_key', 'type', 'page', 'status']],
            ['module_key' => 'navigation', 'show_tabs' => false, 'default_view_mode' => 'builder', 'visible_columns' => ['name', 'scope', 'style_variant', 'is_default']],
            ['module_key' => 'articles', 'show_tabs' => true, 'default_view_mode' => 'table', 'visible_columns' => ['title', 'category', 'page', 'status']],
            ['module_key' => 'services', 'show_tabs' => true, 'default_view_mode' => 'grid', 'visible_columns' => ['title', 'badge', 'page', 'status']],
            ['module_key' => 'media', 'show_tabs' => false, 'default_view_mode' => 'grid', 'visible_columns' => ['name', 'collection_name', 'mime_type', 'size']],
            ['module_key' => 'taxonomies', 'show_tabs' => false, 'default_view_mode' => 'table', 'visible_columns' => ['name', 'slug', 'type', 'usage_count']],
        ];

        foreach ($modules as $module) {
            DB::table('cms_layout_configs')->insert([
                'module_key' => $module['module_key'],
                'kpi_columns_mobile' => 2,
                'kpi_columns_desktop' => 4,
                'density' => 'comfortable',
                'surface_variant' => 'elevated',
                'show_tabs' => $module['show_tabs'],
                'default_view_mode' => $module['default_view_mode'],
                'visible_kpis' => json_encode(['slot-1', 'slot-2', 'slot-3', 'slot-4'], JSON_THROW_ON_ERROR),
                'visible_columns' => json_encode($module['visible_columns'], JSON_THROW_ON_ERROR),
                'public_rhythm' => 'default',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
