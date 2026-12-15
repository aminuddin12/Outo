<?php

namespace App\Http\Controllers\Api\v1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublishedContentPageResource;
use App\Services\Cms\PublishedContentApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublishedContentController extends Controller
{
    public function __construct(
        private readonly PublishedContentApiService $contentService,
    ) {}

    public function show(Request $request, string $slug): JsonResponse
    {
        $page = $this->contentService->findPublishedPage($slug, $request);

        if ($page === null) {
            return response()->json([
                'message' => __('api_platform.errors.content_not_found'),
            ], 404);
        }

        return PublishedContentPageResource::make($page)
            ->response()
            ->header('Content-Language', (string) $request->attributes->get('platform_content_locale'))
            ->header('Vary', 'Accept-Language')
            ->header('Cache-Control', 'private, max-age=60');
    }
}
