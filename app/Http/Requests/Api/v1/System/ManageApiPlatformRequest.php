<?php

namespace App\Http\Requests\Api\v1\System;

use Illuminate\Foundation\Http\FormRequest;

class ManageApiPlatformRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('api.platforms.manage') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
