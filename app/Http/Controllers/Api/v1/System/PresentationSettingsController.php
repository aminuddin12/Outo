<?php

namespace App\Http\Controllers\Api\v1\System;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\System\UpdatePresentationSettingsRequest;
use App\Http\Resources\CmsPresentationProfileResource;
use App\Http\Responses\ApiResponse;
use App\Models\Cms\CmsPresentationProfile;
use App\Models\Cms\CmsPresentationRevision;
use App\Services\Cms\PresentationSchemaRegistry;
use App\Services\Cms\PublicRenderResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PresentationSettingsController extends Controller
{
    public function __construct(
        private readonly PresentationSchemaRegistry $schemaRegistry,
        private readonly PublicRenderResolver $renderResolver,
    ) {}

    public function manifest(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('cms.presentation.manage'), 403);

        return ApiResponse::success($this->schemaRegistry->getManifest());
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('cms.presentation.manage'), 403);

        $profiles = CmsPresentationProfile::query()
            ->with(['activeRevision', 'draftRevision'])
            ->orderBy('scope')
            ->orderBy('profile_key')
            ->get();

        return ApiResponse::success([
            'profiles' => CmsPresentationProfileResource::collection($profiles),
        ]);
    }

    public function store(UpdatePresentationSettingsRequest $request): JsonResponse
    {
        abort_unless($request->user()?->can('cms.presentation.manage'), 403);

        $validated = $request->validated();

        $profile = DB::transaction(function () use ($validated, $request): CmsPresentationProfile {
            $profile = CmsPresentationProfile::query()->create([
                'profile_key' => $validated['profile_key'],
                'name' => $validated['name'],
                'scope' => $validated['scope'],
                'default_values' => $validated['default_values'] ?? [],
                'is_active' => $validated['is_active'] ?? true,
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ]);

            $snapshot = array_merge(
                $this->schemaRegistry->getDefaultValues($validated['scope']),
                $validated['default_values'] ?? [],
            );

            $this->schemaRegistry->validateSnapshot($snapshot, $validated['scope']);

            $revision = CmsPresentationRevision::query()->create([
                'profile_id' => $profile->id,
                'revision_number' => 1,
                'schema_version' => PresentationSchemaRegistry::SCHEMA_VERSION,
                'snapshot' => $snapshot,
                'checksum' => $this->schemaRegistry->computeChecksum($snapshot),
                'change_note' => $validated['change_note'] ?? 'Initial revision',
                'created_by' => $request->user()?->id,
            ]);

            $profile->draft_revision_id = $revision->id;
            $profile->active_revision_id = $revision->id;
            $profile->save();

            return $profile->fresh(['activeRevision', 'draftRevision']);
        });

        return ApiResponse::created(new CmsPresentationProfileResource($profile));
    }

    public function show(Request $request, CmsPresentationProfile $presentationProfile): JsonResponse
    {
        abort_unless($request->user()?->can('cms.presentation.manage'), 403);

        $presentationProfile->load(['activeRevision', 'draftRevision', 'assignments.pinnedRevision']);

        return ApiResponse::success(new CmsPresentationProfileResource($presentationProfile));
    }

    public function update(UpdatePresentationSettingsRequest $request, CmsPresentationProfile $presentationProfile): JsonResponse
    {
        abort_unless($request->user()?->can('cms.presentation.manage'), 403);

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $presentationProfile, $request) {
            $presentationProfile->update([
                'name' => $validated['name'] ?? $presentationProfile->name,
                'scope' => $validated['scope'] ?? $presentationProfile->scope,
                'default_values' => $validated['default_values'] ?? $presentationProfile->default_values,
                'is_active' => $validated['is_active'] ?? $presentationProfile->is_active,
                'updated_by' => $request->user()?->id,
            ]);

            if (isset($validated['default_values'])) {
                $snapshot = array_merge(
                    $this->schemaRegistry->getDefaultValues($presentationProfile->scope),
                    $validated['default_values'],
                );

                $this->schemaRegistry->validateSnapshot($snapshot, $presentationProfile->scope);

                $nextRevision = (CmsPresentationRevision::query()
                    ->where('profile_id', $presentationProfile->id)
                    ->max('revision_number') ?? 0) + 1;

                $revision = CmsPresentationRevision::query()->create([
                    'profile_id' => $presentationProfile->id,
                    'revision_number' => $nextRevision,
                    'schema_version' => PresentationSchemaRegistry::SCHEMA_VERSION,
                    'snapshot' => $snapshot,
                    'checksum' => $this->schemaRegistry->computeChecksum($snapshot),
                    'change_note' => $validated['change_note'] ?? 'Draft revision '.$nextRevision,
                    'created_by' => $request->user()?->id,
                ]);

                $presentationProfile->draft_revision_id = $revision->id;
                $presentationProfile->save();
            }
        });

        $presentationProfile->refresh()->load(['activeRevision', 'draftRevision']);

        return ApiResponse::success(new CmsPresentationProfileResource($presentationProfile));
    }

    public function storeDraft(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('cms.presentation.manage'), 403);

        $validated = $request->validate([
            'profile_id' => ['required', 'exists:cms_presentation_profiles,id'],
            'snapshot' => ['required', 'array'],
            'change_note' => ['nullable', 'string', 'max:500'],
        ]);

        $profile = CmsPresentationProfile::query()->findOrFail($validated['profile_id']);

        $snapshot = array_merge(
            $this->schemaRegistry->getDefaultValues($profile->scope),
            $validated['snapshot'],
        );

        $this->schemaRegistry->validateSnapshot($snapshot, $profile->scope);

        $nextRevision = (CmsPresentationRevision::query()
            ->where('profile_id', $profile->id)
            ->max('revision_number') ?? 0) + 1;

        $revision = CmsPresentationRevision::query()->create([
            'profile_id' => $profile->id,
            'revision_number' => $nextRevision,
            'schema_version' => PresentationSchemaRegistry::SCHEMA_VERSION,
            'snapshot' => $snapshot,
            'checksum' => $this->schemaRegistry->computeChecksum($snapshot),
            'change_note' => $validated['change_note'] ?? 'Draft revision '.$nextRevision,
            'created_by' => $request->user()?->id,
        ]);

        $profile->draft_revision_id = $revision->id;
        $profile->save();

        return ApiResponse::success([
            'revision' => $revision->revision_number,
            'checksum' => $revision->checksum,
        ], 'Draft saved.');
    }

    public function publish(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('cms.presentation.publish'), 403);

        $validated = $request->validate([
            'profile_id' => ['required', 'exists:cms_presentation_profiles,id'],
            'expected_revision' => ['required', 'integer', 'min:1'],
        ]);

        $profile = CmsPresentationProfile::query()->findOrFail($validated['profile_id']);

        $draftRevision = CmsPresentationRevision::query()
            ->where('profile_id', $profile->id)
            ->where('revision_number', $validated['expected_revision'])
            ->first();

        abort_unless($draftRevision !== null, 404, 'Draft revision not found.');
        abort_unless($profile->draft_revision_id === $draftRevision->id, 409, 'Revision is not the current draft.');

        DB::transaction(function () use ($profile, $draftRevision, $request): void {
            $profile->active_revision_id = $draftRevision->id;
            $profile->updated_by = $request->user()?->id;
            $profile->save();

            foreach ($profile->assignments as $assignment) {
                $assignment->pinned_revision_id = $draftRevision->id;
                $assignment->save();
            }

            DB::afterCommit(fn () => $this->renderResolver->invalidateAll());
        });

        return ApiResponse::success([
            'profile_key' => $profile->profile_key,
            'active_revision' => $draftRevision->revision_number,
        ], 'Published.');
    }
}
