<?php

namespace App\Http\Requests\Api\v1\Analitics;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportAnaliticsReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->hasAnyRole(['superadmin', 'admin']) || $user->can('analytics.export'));
    }

    public function rules(): array
    {
        return [
            'scope' => ['sometimes', 'string', Rule::in(['all_reports', 'pages_summary', 'timeline', 'map_clusters', 'countries', 'os', 'visit_time'])],
            'category' => ['sometimes', 'string', Rule::in(['logs', 'security', 'user_actions'])],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'slug' => ['nullable', 'string', 'max:160'],
            'continent' => ['nullable', 'string', 'max:64'],
            'country' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'village' => ['nullable', 'string', 'max:100'],
            'geo_source' => ['nullable', 'string', 'max:32'],
        ];
    }
}
