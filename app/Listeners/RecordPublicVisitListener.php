<?php

namespace App\Listeners;

use App\Events\PublicPageViewed;
use App\Jobs\TrackPublicVisitJob;

class RecordPublicVisitListener
{
    public function handle(PublicPageViewed $event): void
    {
        TrackPublicVisitJob::dispatchSync(
            requestedSlug: $event->requestedSlug,
            resolvedSlug: $event->resolvedSlug,
            ipAddress: $event->ipAddress,
            userAgent: $event->userAgent,
            referer: $event->referer,
            isBot: $event->isBot,
            riskScore: $event->riskScore,
            statusCode: $event->statusCode,
            enrichment: $event->enrichment,
        );
    }
}
