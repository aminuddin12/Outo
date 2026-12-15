<?php

namespace App\Http\Requests\Api\v1\System;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDataRetentionSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->hasRole('superadmin') || $user->can('cms.retention.manage'));
    }

    public function rules(): array
    {
        return [
            'trash_retention_period' => [
                'present',
                'nullable',
                'string',
                Rule::in(['30_days', '2_months', '6_months', '1_year', '2_years', '3_years']),
            ],
        ];
    }
}
