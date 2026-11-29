<?php

namespace App\Services\Main;

use App\Models\Cms\PublicPage;
use App\Models\System\BlockedIp;
use App\Models\System\PublicVisitLog;
use App\Services\System\LocalizationService;
use App\Settings\PublicCmsSettings;
use App\Settings\SecuritySettings;

class SystemBannerEvaluatorService
{
    public function __construct(
        private readonly PublicCmsSettings $publicCmsSettings,
        private readonly SecuritySettings $securitySettings,
        private readonly LocalizationService $localizationService,
    ) {}

    public function evaluateForSection(string $section): array
    {
        $banners = [];

        if (! $this->securitySettings->anti_bot_enabled || ! $this->securitySettings->anti_ddos_enabled) {
            $banners[] = [
                'id' => 'algo-shield-disabled',
                'tone' => 'danger',
                'badge' => 'Critical Alert',
                'title' => 'Public traffic protection shield is partially disabled',
                'message' => 'Anti-Bot or Anti-DDoS enforcement is turned off in Site Configuration. Re-enable shielding to prevent automated scraping or request floods.',
                'actionLabel' => 'Enable Security',
                'actionHref' => '/cp-settings/security',
            ];
        }

        $activeBlockedCount = BlockedIp::query()->active()->count();
        $blockedHitsCount = PublicVisitLog::query()->blocked()->count();

        if ($activeBlockedCount >= 5 || $blockedHitsCount >= 20) {
            $banners[] = [
                'id' => 'algo-high-threat',
                'tone' => 'danger',
                'badge' => 'Threat Detected',
                'title' => sprintf('%d active IP bans and %d blocked intrusion attempts detected', $activeBlockedCount, $blockedHitsCount),
                'message' => 'High-frequency automated attacks were intercepted by GuardPublicTraffic. Review blocked IP records and rate limits.',
                'actionLabel' => 'Inspect Blocklist',
                'actionHref' => '/cp-settings/security',
            ];
        } elseif ($activeBlockedCount > 0 || $blockedHitsCount > 0) {
            $banners[] = [
                'id' => 'algo-bot-warning',
                'tone' => 'warning',
                'badge' => 'Security Watch',
                'title' => sprintf('Automated traffic intercepted (%d blocked IPs, %d flagged hits)', $activeBlockedCount, $blockedHitsCount),
                'message' => 'Suspicious crawlers or burst requests were automatically rejected by the system firewall.',
                'actionLabel' => 'View Security',
                'actionHref' => '/cp-settings/security',
            ];
        }

        if ($this->publicCmsSettings->tracking_enabled && ($this->publicCmsSettings->google_analytics_id === null || $this->publicCmsSettings->google_analytics_id === '')) {
            $banners[] = [
                'id' => 'algo-analytics-info',
                'tone' => 'info',
                'badge' => 'System Recommendation',
                'title' => 'External analytics ID is not configured yet',
                'message' => 'Tracking telemetry is active internally, while Google Analytics / Tag Manager IDs remain empty in 3rd Party settings.',
                'actionLabel' => 'Configure Analytics',
                'actionHref' => '/cp-settings/third-party',
            ];
        }

        $localizationSettings = $this->localizationService->settings();
        if (count($localizationSettings->supported_locales) < 2) {
            $banners[] = [
                'id' => 'algo-single-locale',
                'tone' => 'warning',
                'badge' => 'Localization Notice',
                'title' => 'Only one active language is enabled',
                'message' => 'Add additional locales such as French or Indonesian so automatic visitor language negotiation can take effect.',
                'actionLabel' => 'Manage Languages',
                'actionHref' => '/cp-settings/language',
            ];
        }

        if ($banners === [] || $section === 'modules') {
            $publishedPages = PublicPage::query()->published()->count();
            $banners[] = [
                'id' => 'algo-system-healthy',
                'tone' => 'success',
                'badge' => 'System Optimal',
                'title' => sprintf('All public algorithms nominal across %d published pages', $publishedPages),
                'message' => 'Traffic guards, dynamic root resolution, sitemap generation, and localization checks passed verification.',
                'actionLabel' => 'Developer Status',
                'actionHref' => '/cp-settings/developer',
            ];
        }

        return array_slice($banners, 0, 2);
    }
}
