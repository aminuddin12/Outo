<?php

namespace App\Listeners;

use App\Events\PublicPagePublishStateChanged;
use App\Services\Cms\PublicRenderResolver;

class InvalidatePublicPageRenderCacheListener
{
    public function __construct(
        private readonly PublicRenderResolver $renderResolver,
    ) {}

    public function handle(PublicPagePublishStateChanged $event): void
    {
        $this->renderResolver->invalidateAll();
    }
}
