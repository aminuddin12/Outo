<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Cms\SitemapService;
use App\Settings\PublicCmsSettings;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __construct(
        private readonly PublicCmsSettings $settings,
        private readonly SitemapService $sitemapService,
    ) {}

    public function __invoke(): Response
    {
        if (! $this->settings->sitemap_enabled) {
            abort(404);
        }

        return response($this->sitemapService->renderXml(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
