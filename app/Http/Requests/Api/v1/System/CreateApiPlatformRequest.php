<?php

namespace App\Http\Requests\Api\v1\System;

use App\Models\System\ApiPlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateApiPlatformRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('api.platforms.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('api_platforms', 'identifier')],
            'name' => ['required', 'string', 'max:120'],
            'scopes' => ['required', 'array', 'min:1', 'max:'.count(ApiPlatform::AVAILABLE_SCOPES)],
            'scopes.*' => ['required', 'string', 'distinct:strict', Rule::in(ApiPlatform::AVAILABLE_SCOPES)],
            'rate_limit_per_minute' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}
