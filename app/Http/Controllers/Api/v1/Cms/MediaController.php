<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\UploadMediaRequest;
use App\Http\Resources\MediaResource;
use App\Http\Responses\ApiResponse;
use App\Models\Cms\PublicPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaController extends Controller
{
    public function library(Request $request): AnonymousResourceCollection
    {
        abort_unless(
            $request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        return MediaResource::collection(Media::query()->latest()->paginate(24));
    }

    public function uploadLibrary(UploadMediaRequest $request): JsonResponse
    {
        $pageId = $request->integer('public_page_id');
        $publicPage = $pageId > 0
            ? PublicPage::query()->findOrFail($pageId)
            : PublicPage::query()->ordered()->firstOrFail();

        return $this->store($request, $publicPage);
    }

    public function index(Request $request, PublicPage $publicPage): AnonymousResourceCollection
    {
        abort_unless(
            $request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        return MediaResource::collection($publicPage->media()->latest()->get());
    }

    public function store(UploadMediaRequest $request, PublicPage $publicPage): JsonResponse
    {
        $file = $request->file('file');
        assert($file instanceof UploadedFile);

        $collection = (string) ($request->validated('collection') ?? 'gallery');
        $adder = $publicPage->addMedia($file);

        if ($request->filled('name')) {
            $adder->usingName((string) $request->validated('name'));
        }

        $media = $adder->toMediaCollection($collection);

        return MediaResource::make($media)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Media $media): JsonResponse
    {
        abort_unless(
            $request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        return MediaResource::make($media)->response();
    }

    public function update(Request $request, Media $media): JsonResponse
    {
        abort_unless(
            $request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'custom_properties' => ['sometimes', 'array'],
        ]);

        if (isset($validated['name'])) {
            $media->name = $validated['name'];
        }
        if (isset($validated['custom_properties'])) {
            $media->custom_properties = array_merge(
                $media->custom_properties ?? [],
                $validated['custom_properties'],
            );
        }
        $media->save();

        return MediaResource::make($media)->response();
    }

    public function destroy(Request $request, Media $media): JsonResponse
    {
        abort_unless(
            $request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        $media->delete();

        return ApiResponse::success(null, 'Media deleted.');
    }
}
