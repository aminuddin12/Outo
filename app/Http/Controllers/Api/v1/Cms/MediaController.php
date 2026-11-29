<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\UploadMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Cms\PublicPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaController extends Controller
{
    public function index(Request $request, PublicPage $publicPage): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('cms.view') || $request->user()?->hasRole('admin'), 403);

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

    public function destroy(Request $request, Media $media): JsonResponse
    {
        abort_unless($request->user()?->can('cms.manage') || $request->user()?->hasRole('admin'), 403);

        $media->delete();

        return response()->json([
            'message' => 'Media deleted.',
        ]);
    }
}
