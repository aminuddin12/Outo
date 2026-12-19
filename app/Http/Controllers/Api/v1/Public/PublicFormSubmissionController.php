<?php

namespace App\Http\Controllers\Api\v1\Public;

use App\Helpers\IpFingerprintHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Public\StorePublicFormSubmissionRequest;
use App\Http\Resources\Cms\FormSubmissionResource;
use App\Models\Cms\FormDefinition;
use App\Models\Cms\FormRevision;
use App\Services\Cms\FormSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PublicFormSubmissionController extends Controller
{
    public function __construct(
        private readonly FormSubmissionService $submissionService,
    ) {}

    public function store(
        StorePublicFormSubmissionRequest $request,
        string $form
    ): JsonResponse {
        $validated = $request->validated();

        $formModel = FormDefinition::query()->where('slug', $form)->first();

        if ($formModel === null) {
            return response()->json([
                'message' => 'Form not found.',
            ], 404);
        }

        $revision = FormRevision::query()
            ->where('form_definition_id', $formModel->getKey())
            ->where('is_published', true)
            ->first();

        if ($revision === null) {
            return response()->json([
                'message' => 'Form is not published or has no published revision.',
            ], 404);
        }

        $ipAddress = IpFingerprintHelper::resolveIp($request);
        $ipHash = IpFingerprintHelper::hashIp($ipAddress);

        $mediaFiles = [];
        if ($request->hasFile('files')) {
            $mediaFiles = $request->file('files');
        }

        $submission = $this->submissionService->createSubmission(
            $formModel,
            $revision,
            $validated['field_data'] ?? [],
            $validated['pii_data'] ?? null,
            $validated['submission_token'] ?? (string) Str::uuid(),
            $ipHash,
            $validated['consent_version'] ?? null,
            $validated['consent_given_at'] ? Carbon::parse($validated['consent_given_at']) : null,
            'submitted',
            $mediaFiles,
        );

        return response()->json([
            'message' => 'Submission created.',
            'data' => FormSubmissionResource::make($submission->load('media'))->resolve($request),
        ], 201);
    }
}
