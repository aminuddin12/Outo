<?php

namespace App\Http\Requests\Api\v1\System;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCmsLayoutConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->hasRole('superadmin') || $user->can('cms.layout.manage'));
    }

    public function rules(): array
    {
        return [
            'kpi_columns_mobile' => ['sometimes', 'integer', 'min:1', 'max:4'],
            'kpi_columns_desktop' => ['sometimes', 'integer', 'min:1', 'max:6'],
            'density' => ['sometimes', 'string', Rule::in(['compact', 'comfortable', 'spacious'])],
            'surface_variant' => ['sometimes', 'string', Rule::in(['default', 'elevated', 'muted'])],
            'show_tabs' => ['sometimes', 'boolean'],
            'default_view_mode' => ['sometimes', 'string', Rule::in(['table', 'builder', 'grid', 'cards'])],
            'visible_kpis' => ['nullable', 'array'],
            'visible_kpis.*' => ['string', 'max:64'],
            'visible_columns' => ['nullable', 'array'],
            'visible_columns.*' => ['string', 'max:64'],
            'public_rhythm' => ['sometimes', 'string', Rule::in(['compact', 'default', 'spacious'])],
        ];
    }
}
