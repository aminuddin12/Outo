<?php

namespace App\Jobs;

use App\Services\Cms\SitemapService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GeneratePublicSitemapJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ?string $outputPath = null,
    ) {}

    public function handle(SitemapService $sitemapService): void
    {
        $sitemapService->writeToFile($this->outputPath ?? public_path('sitemap.xml'));
    }
}
