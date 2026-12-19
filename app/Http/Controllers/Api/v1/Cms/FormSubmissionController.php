<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Resources\Cms\FormSubmissionResource;
use App\Models\Cms\FormDefinition;
use App\Models\Cms\FormRevision;
use App\Models\Cms\FormSubmission;
use App\Services\Cms\FormSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FormSubmissionController extends Controller
{
    public function __construct(
        private readonly FormSubmissionService $submissionService,
    ) {}

    public function index(Request $request, FormDefinition $form): JsonResponse
    {
        Gate::authorize('cms.forms.read');

        $query = FormSubmission::query()
            ->where('form_definition_id', $form->getKey())
            ->with('media')
            ->orderBy('submitted_at', 'desc');

        if ($request->has('status')) {
            $query->where('status', $request->string('status'));
        }

        $submissions = $query->paginate($request->integer('per_page', 25));

        return response()->json([
            'data' => FormSubmissionResource::collection($submissions->items()),
            'meta' => [
                'current_page' => $submissions->currentPage(),
                'per_page' => $submissions->perPage(),
                'total' => $submissions->total(),
                'last_page' => $submissions->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, FormDefinition $form): JsonResponse
    {
        Gate::authorize('cms.forms.manage');

        $validated = $request->validate([
            'field_data' => ['sometimes', 'array'],
            'pii_data' => ['sometimes', 'array'],
            'submission_token' => ['sometimes', 'string', 'max:191', 'unique:cms_form_submissions,submission_token'],
            'ip_hash' => ['sometimes', 'nullable', 'string', 'max:255'],
            'consent_version' => ['sometimes', 'nullable', 'string', 'max:40'],
            'consent_given_at' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', 'string', Rule::in(['draft', 'submitted', 'approved', 'rejected'])],
            'media_files.*' => ['sometimes', 'file', 'max:10240'],
        ]);

        $revision = FormRevision::query()
            ->where('form_definition_id', $form->getKey())
            ->where('is_published', true)
            ->first();

        if ($revision === null) {
            return response()->json([
                'message' => 'No published revision for this form.',
            ], 404);
        }

        $mediaFiles = [];
        if ($request->hasFile('media_files')) {
            $mediaFiles = $request->file('media_files');
        }

        $submission = $this->submissionService->createSubmission(
            $form,
            $revision,
            $validated['field_data'] ?? [],
            $validated['pii_data'] ?? null,
            $validated['submission_token'] ?? (string) Str::uuid(),
            $validated['ip_hash'] ?? null,
            $validated['consent_version'] ?? null,
            $validated['consent_given_at'] ? Carbon::parse($validated['consent_given_at']) : null,
            $validated['status'] ?? 'submitted',
            $mediaFiles,
        );

        return response()->json([
            'message' => 'Submission created.',
            'data' => FormSubmissionResource::make($submission->load('media'))->resolve($request),
        ], 201);
    }

    public function show(Request $request, FormDefinition $form, FormSubmission $submission): JsonResponse
    {
        Gate::authorize('cms.forms.read');

        if ($submission->form_definition_id !== $form->getKey()) {
            return response()->json([
                'message' => 'Submission does not belong to this form.',
            ], 404);
        }

        $submission->load('media');

        return response()->json([
            'data' => FormSubmissionResource::make($submission)->resolve($request),
        ]);
    }

    public function updateStatus(Request $request, FormDefinition $form, FormSubmission $submission): JsonResponse
    {
        Gate::authorize('cms.forms.manage');

        if ($submission->form_definition_id !== $form->getKey()) {
            return response()->json([
                'message' => 'Submission does not belong to this form.',
            ], 404);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['draft', 'submitted', 'approved', 'rejected'])],
        ]);

        $this->submissionService->updateStatus($submission, $validated['status'], $request->user()?->getKey());

        $submission->load('media');

        return response()->json([
            'message' => 'Submission status updated.',
            'data' => FormSubmissionResource::make($submission)->resolve($request),
        ]);
    }

    public function redactIp(Request $request, FormDefinition $form, FormSubmission $submission): JsonResponse
    {
        Gate::authorize('cms.forms.manage');

        if ($submission->form_definition_id !== $form->getKey()) {
            return response()->json([
                'message' => 'Submission does not belong to this form.',
            ], 404);
        }

        $this->submissionService->redactIp($submission);

        return response()->json([
            'message' => 'IP redacted.',
            'data' => [
                'id' => $submission->fresh()->getKey(),
                'ip_hash' => $submission->fresh()->ip_hash,
            ],
        ]);
    }

    public function destroy(Request $request, FormDefinition $form, FormSubmission $submission): JsonResponse
    {
        Gate::authorize('cms.forms.manage');

        if ($submission->form_definition_id !== $form->getKey()) {
            return response()->json([
                'message' => 'Submission does not belong to this form.',
            ], 404);
        }

        $submission->delete();

        return response()->json([
            'message' => 'Submission deleted.',
        ]);
    }

    public function purgeExpired(Request $request): JsonResponse
    {
        Gate::authorize('cms.forms.manage');

        $count = $this->submissionService->purgeExpired();

        return response()->json([
            'message' => 'Expired submissions purged.',
            'data' => [
                'purged' => $count,
            ],
        ]);
    }

    public function export(Request $request, FormDefinition $form): JsonResponse
    {
        Gate::authorize('cms.forms.export');

        $submissions = FormSubmission::query()
            ->where('form_definition_id', $form->getKey())
            ->orderBy('submitted_at', 'desc')
            ->get();

        $data = $submissions->map(fn ($s) => [
            'submission_token' => $s->submission_token,
            'field_data' => json_encode($s->field_data, JSON_UNESCAPED_UNICODE),
            'status' => $s->status,
            'submitted_at' => $s->submitted_at?->toISOString(),
            'ip_hash' => $s->ip_hash,
        ])->toArray();

        return response()->json([
            'message' => 'Export data ready.',
            'data' => $data,
            'meta' => [
                'form_id' => $form->getKey(),
                'form_slug' => $form->slug,
                'count' => count($data),
            ],
        ]);
    }
}
