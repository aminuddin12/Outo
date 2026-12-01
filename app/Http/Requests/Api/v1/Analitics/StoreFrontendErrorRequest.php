<?php

namespace App\Http\Requests\Api\v1\Analitics;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFrontendErrorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'level' => ['sometimes', 'string', Rule::in(['error', 'warning', 'info', 'critical'])],
            'category' => ['sometimes', 'string', 'max:64'],
            'message' => ['required', 'string', 'max:2000'],
            'url' => ['nullable', 'string', 'max:512'],
            'route_name' => ['nullable', 'string', 'max:128'],
            'stack_trace' => ['nullable', 'string', 'max:10000'],
            'context' => ['nullable', 'array'],
        ];
    }
}
