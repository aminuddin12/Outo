<?php

namespace App\Http\Requests\Api\v1\System;

use Illuminate\Foundation\Http\FormRequest;

class BlockIpRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('system.security') || $user->hasRole('admin'));
    }

    public function rules(): array
    {
        return [
            'ip_address' => ['required', 'ip'],
            'reason' => ['required', 'string', 'max:255'],
            'is_permanent' => ['sometimes', 'boolean'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:525600'],
        ];
    }
}
