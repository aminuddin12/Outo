<?php

namespace App\Http\Controllers\Api\v1\System;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Jobs\GeneratePublicSitemapJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SitemapController extends Controller
{
    public function regenerate(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasRole('admin'), 403);

        GeneratePublicSitemapJob::dispatch();

        return ApiResponse::success(
            ['sitemap_url' => url('/sitemap.xml')],
            'Sitemap regeneration queued.',
            202,
        );
    }
}
