<?php

use App\Events\PublicPagePublishStateChanged;
use App\Jobs\GeneratePublicSitemapJob;
use App\Listeners\InvalidatePublicPageRenderCacheListener;
use App\Listeners\RegenerateSitemapListener;
use App\Services\Cms\PublicRenderResolver;
use App\Settings\PublicCmsSettings;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

uses(TestCase::class);

test('publish state event is dispatched after transaction commit', function () {
    Event::fake([PublicPagePublishStateChanged::class]);

    DB::beginTransaction();
    PublicPagePublishStateChanged::dispatch([41, 42], true, 12);

    Event::assertNotDispatched(PublicPagePublishStateChanged::class);

    DB::commit();

    Event::assertDispatched(
        PublicPagePublishStateChanged::class,
        fn (PublicPagePublishStateChanged $event): bool => $event->pageIds === [41, 42]
            && $event->isPublished
            && $event->actorId === 12,
    );
});

test('publish state event is discarded when its transaction rolls back', function () {
    Event::fake([PublicPagePublishStateChanged::class]);

    try {
        DB::transaction(function (): void {
            PublicPagePublishStateChanged::dispatch([41], false, 12);

            throw new RuntimeException('Force transaction rollback.');
        });
    } catch (RuntimeException) {
    }

    Event::assertNotDispatched(PublicPagePublishStateChanged::class);
});

test('publish state listener invalidates the public render cache', function () {
    $renderResolver = Mockery::mock(PublicRenderResolver::class);
    $renderResolver->shouldReceive('invalidateAll')->once();

    $listener = new InvalidatePublicPageRenderCacheListener($renderResolver);
    $listener->handle(new PublicPagePublishStateChanged([41], true, 12));
});

test('publish state listener queues a sitemap refresh when enabled', function () {
    Bus::fake([GeneratePublicSitemapJob::class]);

    $settings = Mockery::mock(PublicCmsSettings::class);
    $settings->sitemap_enabled = true;

    $listener = new RegenerateSitemapListener($settings);
    $listener->handlePagePublishStateChanged(new PublicPagePublishStateChanged([41, 42], true, 12));

    Bus::assertDispatched(GeneratePublicSitemapJob::class);
});
