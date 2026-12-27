<?php

namespace App\Http\Controllers\Api\v1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublishedContentPageResource;
use App\Http\Responses\ApiResponse;
use App\Services\Cms\PublicRenderResolver;
use App\Services\Cms\PublishedContentApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PublishedContentController extends Controller
{
    public function __construct(
        private readonly PublishedContentApiService $contentService,
        private readonly PublicRenderResolver $renderResolver,
    ) {}

    public function show(Request $request, string $slug): JsonResponse
    {
        $page = $this->contentService->findPublishedPage($slug, $request);

        if ($page === null) {
            return ApiResponse::notFound(__('api_platform.errors.content_not_found'));
        }

        $resourcePayload = PublishedContentPageResource::make($page)->resolve($request);
        $renderResult = $this->renderResolver->resolveForPage($slug, $request);
        $resolvedPage = is_array($renderResult['page'] ?? null) ? $renderResult['page'] : [];
        $resolvedLocale = $resolvedPage['locale'] ?? $request->attributes->get('platform_content_locale') ?? app()->getLocale();
        $resolvedFallbackLocale = $resolvedPage['fallback_locale'] ?? $request->attributes->get('platform_content_fallback_locale') ?? config('app.fallback_locale');

        return ApiResponse::success(
            $resourcePayload,
            'Published content retrieved.',
            SymfonyResponse::HTTP_OK,
            [
                'schema_version' => $resolvedPage['schema_version'] ?? 1,
                'presentation_revision' => $resolvedPage['presentation_revision'] ?? null,
                'content_revision' => $resolvedPage['content_revision'] ?? null,
                'locale' => $resolvedLocale,
                'fallback_locale' => $resolvedFallbackLocale,
                'presentation' => [
                    'theme' => $resolvedPage['theme'] ?? [],
                    'layout' => $resolvedPage['layout'] ?? [],
                    'navigation' => $resolvedPage['navigation'] ?? [],
                    'content' => $resolvedPage['content'] ?? [],
                    'motion' => $resolvedPage['motion'] ?? [],
                    'accessibility' => $resolvedPage['accessibility'] ?? [],
                ],
                'content' => [
                    'slug' => $resolvedPage['slug'] ?? $resourcePayload['page']['slug'],
                    'title' => $resolvedPage['title'] ?? $resourcePayload['page']['title'],
                    'description' => $resolvedPage['description'] ?? $resourcePayload['page']['description'],
                    'seo' => $resolvedPage['seo'] ?? $resourcePayload['page']['seo'],
                    'tags' => $resolvedPage['tags'] ?? $resourcePayload['page']['tags'],
                    'sections' => $resolvedPage['sections'] ?? $resourcePayload['page']['sections'],
                ],
            ]
        )->header('Content-Language', (string) $request->attributes->get('platform_content_locale'))
            ->header('Vary', 'Accept-Language')
            ->header('Cache-Control', 'private, max-age=60');
    }
}
