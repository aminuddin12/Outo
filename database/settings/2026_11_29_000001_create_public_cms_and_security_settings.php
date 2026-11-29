<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('public_cms.default_entry_slug', 'home');
        $this->migrator->add('public_cms.default_entry_mode', 'render');
        $this->migrator->add('public_cms.site_name', 'Outo');
        $this->migrator->add('public_cms.site_tagline', 'Modular Content & Operations Platform');
        $this->migrator->add('public_cms.seo_title_template', '{title} — {site}');
        $this->migrator->add('public_cms.seo_default_description', 'Build, organize, and publish modular public pages, articles, and services from one unified workspace.');
        $this->migrator->add('public_cms.seo_default_keywords', 'cms, modular platform, public web, services, articles');
        $this->migrator->add('public_cms.seo_default_og_image', null);
        $this->migrator->add('public_cms.seo_robots', 'index,follow');
        $this->migrator->add('public_cms.google_analytics_id', null);
        $this->migrator->add('public_cms.google_tag_manager_id', null);
        $this->migrator->add('public_cms.meta_pixel_id', null);
        $this->migrator->add('public_cms.tracking_enabled', true);
        $this->migrator->add('public_cms.ad_slots_enabled', true);
        $this->migrator->add('public_cms.sitemap_enabled', true);

        $this->migrator->add('security.anti_bot_enabled', true);
        $this->migrator->add('security.anti_ddos_enabled', true);
        $this->migrator->add('security.rate_limit_per_minute', 60);
        $this->migrator->add('security.burst_limit_per_10s', 20);
        $this->migrator->add('security.auto_ban_threshold', 3);
        $this->migrator->add('security.ban_duration_minutes', 60);
        $this->migrator->add('security.block_empty_user_agent', true);
        $this->migrator->add('security.require_browser_headers', false);
        $this->migrator->add('security.blocked_user_agents', [
            'curl',
            'wget',
            'python-requests',
            'python-urllib',
            'scrapy',
            'httpclient',
            'go-http-client',
            'libwww-perl',
            'axios',
            'node-fetch',
            'postmanruntime',
            'insomnia',
            'headlesschrome',
            'phantomjs',
            'selenium',
            'playwright',
            'puppeteer',
            'mechanize',
            'masscan',
            'nikto',
            'sqlmap',
            'nmap',
            'petalbot',
            'bytespider',
            'ahrefsbot',
            'semrushbot',
            'googlebot',
            'bingbot',
            'yandexbot',
            'baiduspider',
            'duckduckbot',
            'crawler',
            'spider',
            'scraper',
        ]);
        $this->migrator->add('security.allowed_crawler_user_agents', []);
        $this->migrator->add('security.whitelisted_ips', []);
        $this->migrator->add('security.alert_email', null);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('public_cms.default_entry_slug');
        $this->migrator->deleteIfExists('public_cms.default_entry_mode');
        $this->migrator->deleteIfExists('public_cms.site_name');
        $this->migrator->deleteIfExists('public_cms.site_tagline');
        $this->migrator->deleteIfExists('public_cms.seo_title_template');
        $this->migrator->deleteIfExists('public_cms.seo_default_description');
        $this->migrator->deleteIfExists('public_cms.seo_default_keywords');
        $this->migrator->deleteIfExists('public_cms.seo_default_og_image');
        $this->migrator->deleteIfExists('public_cms.seo_robots');
        $this->migrator->deleteIfExists('public_cms.google_analytics_id');
        $this->migrator->deleteIfExists('public_cms.google_tag_manager_id');
        $this->migrator->deleteIfExists('public_cms.meta_pixel_id');
        $this->migrator->deleteIfExists('public_cms.tracking_enabled');
        $this->migrator->deleteIfExists('public_cms.ad_slots_enabled');
        $this->migrator->deleteIfExists('public_cms.sitemap_enabled');

        $this->migrator->deleteIfExists('security.anti_bot_enabled');
        $this->migrator->deleteIfExists('security.anti_ddos_enabled');
        $this->migrator->deleteIfExists('security.rate_limit_per_minute');
        $this->migrator->deleteIfExists('security.burst_limit_per_10s');
        $this->migrator->deleteIfExists('security.auto_ban_threshold');
        $this->migrator->deleteIfExists('security.ban_duration_minutes');
        $this->migrator->deleteIfExists('security.block_empty_user_agent');
        $this->migrator->deleteIfExists('security.require_browser_headers');
        $this->migrator->deleteIfExists('security.blocked_user_agents');
        $this->migrator->deleteIfExists('security.allowed_crawler_user_agents');
        $this->migrator->deleteIfExists('security.whitelisted_ips');
        $this->migrator->deleteIfExists('security.alert_email');
    }
};
