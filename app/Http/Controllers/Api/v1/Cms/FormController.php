<?php

namespace App\Http\Controllers\Api\v1\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Cms\StoreFormDefinitionRequest;
use App\Http\Requests\Api\v1\Cms\UpdateFormDefinitionRequest;
use App\Http\Resources\Cms\FormResource;
use App\Http\Responses\ApiResponse;
use App\Models\Cms\FormDefinition;
use App\Services\Cms\FormDefinitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class FormController extends Controller
{
    public function __construct(
        private readonly FormDefinitionService $formService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('cms.forms.read');

        $query = FormDefinition::query()->with(['creator', 'updater', 'revisions']);

        if ($request->has('status')) {
            $query->where('status', $request->string('status'));
        }

        $forms = $query->orderBy('updated_at', 'desc')
            ->paginate($request->integer('per_page', 25));

        return ApiResponse::success(
            FormResource::collection($forms->items()),
            'Form definitions retrieved.',
            SymfonyResponse::HTTP_OK,
            [
                'pagination' => [
                    'current_page' => $forms->currentPage(),
                    'per_page' => $forms->perPage(),
                    'total' => $forms->total(),
                    'last_page' => $forms->lastPage(),
                ],
            ]
        );
    }

    public function store(StoreFormDefinitionRequest $request): JsonResponse
    {
        Gate::authorize('cms.forms.manage');

        $definition = $this->formService->create($request->validated(), $request->user());

        return ApiResponse::created(
            FormResource::make($definition)->resolve($request),
            'Form definition created.'
        );
    }

    public function show(Request $request, FormDefinition $form): JsonResponse
    {
        Gate::authorize('cms.forms.read');

        $form->load(['creator', 'updater']);

        return ApiResponse::success(
            FormResource::make($form)->resolve($request),
            'Form definition retrieved.'
        );
    }

    public function schema(Request $request, FormDefinition $form): JsonResponse
    {
        Gate::authorize('cms.forms.read');

        $revision = $form->publishedRevision()->first();

        if ($revision === null) {
            return ApiResponse::notFound('Form tidak memiliki revision yang dipublish.');
        }

        $fields = $revision->fields->map(fn ($f) => [
            'field_key' => $f->field_key,
            'field_type' => $f->field_type,
            'label' => $f->label,
            'validation_rules' => $f->validation_rules,
            'is_required' => $f->is_required,
            'is_pii' => $f->is_pii,
            'is_searchable' => $f->is_searchable,
            'sort_order' => $f->sort_order,
            'options' => $f->options,
        ])->values()->all();

        return ApiResponse::success([
            'form_id' => $form->getKey(),
            'form_slug' => $form->slug,
            'form_name' => $form->name,
            'revision_number' => $revision->revision_number,
            'consent_wording' => $revision->consent_wording,
            'consent_version' => $revision->consent_version,
            'spam_policy' => $form->spam_policy,
            'retention_period' => $form->retention_period,
            'pii_fields' => $form->pii_fields,
            'searchable_fields' => $form->searchable_fields,
            'fields' => $fields,
        ], 'Form schema retrieved.');
    }

    public function update(UpdateFormDefinitionRequest $request, FormDefinition $form): JsonResponse
    {
        Gate::authorize('cms.forms.manage');

        $this->formService->updateDefinition($form, $request->validated(), $request->user());

        return ApiResponse::success(
            FormResource::make($form->fresh())->resolve($request),
            'Form definition updated.'
        );
    }

    public function publish(Request $request, FormDefinition $form): JsonResponse
    {
        Gate::authorize('cms.forms.publish');

        $this->formService->publish($form, $request->user());

        return ApiResponse::success(
            FormResource::make($form->fresh())->resolve($request),
            'Form definition published.'
        );
    }

    public function archive(Request $request, FormDefinition $form): JsonResponse
    {
        Gate::authorize('cms.forms.manage');

        $this->formService->archive($form, $request->user());

        return ApiResponse::success(
            FormResource::make($form->fresh())->resolve($request),
            'Form definition archived.'
        );
    }

    public function destroy(Request $request, FormDefinition $form): JsonResponse
    {
        Gate::authorize('cms.forms.manage');

        $form->delete();

        return ApiResponse::success(null, 'Form definition deleted.');
    }
}
