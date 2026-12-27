<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\ReorderPublicSectionsRequest;
use App\Http\Requests\Api\v1\Cms\StorePublicSectionRequest;
use App\Http\Requests\Api\v1\Cms\UpdatePublicSectionRequest;
use App\Http\Resources\CmsSectionResource;
use App\Models\Cms\PublicSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class PublicSectionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless(
            $request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        $query = PublicSection::query()
            ->with('page:id,title,slug')
            ->ordered();

        if ($request->filled('public_page_id')) {
            $query->where('public_page_id', $request->integer('public_page_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', (string) $request->string('type'));
        }

        return CmsSectionResource::collection($query->get());
    }

    public function store(StorePublicSectionRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (! isset($data['sort_order'])) {
            $maxOrder = (int) PublicSection::query()
                ->where('public_page_id', $data['public_page_id'])
                ->max('sort_order');
            $data['sort_order'] = $maxOrder + 1;
        }

        $section = PublicSection::query()->create($data)->load('page:id,title,slug');

        return CmsSectionResource::make($section)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, PublicSection $publicSection): JsonResponse
    {
        abort_unless(
            $request->user()?->can('cms.view') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        $publicSection->load('page:id,title,slug');

        return CmsSectionResource::make($publicSection)->response();
    }

    public function update(UpdatePublicSectionRequest $request, PublicSection $publicSection): JsonResponse
    {
        $publicSection->update($request->validated());
        $publicSection->refresh()->load('page:id,title,slug');

        return CmsSectionResource::make($publicSection)->response();
    }

    public function destroy(Request $request, PublicSection $publicSection): JsonResponse
    {
        abort_unless(
            $request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        $publicSection->delete();

        return response()->json([
            'message' => 'Section deleted.',
        ]);
    }

    public function restore(Request $request, PublicSection $publicSection): JsonResponse
    {
        abort_unless(
            $request->user()?->can('cms.manage') || $request->user()?->hasAnyRole(['admin', 'superadmin']),
            403,
        );

        if ($publicSection->trashed()) {
            $publicSection->restore();
        }

        $publicSection->load('page:id,title,slug');

        return CmsSectionResource::make($publicSection)->response();
    }

    public function reorder(ReorderPublicSectionsRequest $request): JsonResponse
    {
        $items = $request->validated('items');

        DB::transaction(function () use ($items): void {
            foreach ($items as $item) {
                $updates = ['sort_order' => $item['sort_order']];

                if (isset($item['public_page_id'])) {
                    $updates['public_page_id'] = $item['public_page_id'];
                }

                PublicSection::query()
                    ->whereKey($item['id'])
                    ->update($updates);
            }
        });

        return response()->json([
            'message' => 'Sections reordered.',
        ]);
    }
}
