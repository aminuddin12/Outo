<?php

namespace App\Listeners;

use App\Events\PublicPagePublishStateChanged;
use App\Events\PublicSettingsUpdated;
use App\Jobs\GeneratePublicSitemapJob;
use App\Settings\PublicCmsSettings;

class RegenerateSitemapListener
{
    public function __construct(
        private readonly PublicCmsSettings $publicCmsSettings,
    ) {}

    public function handle(PublicSettingsUpdated $event): void
    {
        if (! in_array($event->group, ['public_cms', 'localization'], true) || ! $this->publicCmsSettings->sitemap_enabled) {
            return;
        }

        GeneratePublicSitemapJob::dispatch();
    }

    public function handlePagePublishStateChanged(PublicPagePublishStateChanged $event): void
    {
        if (! $this->publicCmsSettings->sitemap_enabled) {
            return;
        }

        GeneratePublicSitemapJob::dispatch();
    }
}
