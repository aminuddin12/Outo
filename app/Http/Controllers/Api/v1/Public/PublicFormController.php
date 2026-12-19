<?php

namespace App\Http\Controllers\Api\v1\Public;

use App\Http\Controllers\Controller;
use App\Models\Cms\FormDefinition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicFormController extends Controller
{
    public function schema(Request $request, string $form): JsonResponse
    {
        $formModel = FormDefinition::query()->where('slug', $form)->first();

        if ($formModel === null) {
            return response()->json([
                'message' => 'Form not found.',
            ], 404);
        }

        $revision = $formModel->publishedRevision()->first();

        if ($revision === null) {
            return response()->json([
                'message' => 'Form not published or no published revision.',
            ], 404);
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

        return response()->json([
            'data' => [
                'form_id' => $formModel->getKey(),
                'form_slug' => $formModel->slug,
                'form_name' => $formModel->name,
                'revision_number' => $revision->revision_number,
                'consent_wording' => $revision->consent_wording,
                'consent_version' => $revision->consent_version,
                'spam_policy' => $formModel->spam_policy,
                'retention_period' => $formModel->retention_period,
                'pii_fields' => $formModel->pii_fields,
                'searchable_fields' => $formModel->searchable_fields,
                'fields' => $fields,
            ],
        ]);
    }
}
