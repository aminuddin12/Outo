<?php

namespace App\Http\Requests\Api\v1\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicTelemetryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:160'],
            'event_type' => ['required', 'string', Rule::in(['scroll', 'click', 'search', 'navigation'])],
            'scroll_depth' => ['nullable', 'integer', 'min:0', 'max:100'],
            'target_label' => ['nullable', 'string', 'max:255'],
            'from_slug' => ['nullable', 'string', 'max:160'],
            'to_slug' => ['nullable', 'string', 'max:160'],
            'search_query' => ['nullable', 'string', 'max:255'],
            'duration_ms' => ['sometimes', 'integer', 'min:0', 'max:3600000'],
            'device_type' => ['sometimes', 'string', Rule::in(['desktop', 'mobile', 'tablet'])],
            'locale' => ['sometimes', 'string', 'max:16'],
        ];
    }
}
