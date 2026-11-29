<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAdSlotTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.ads') || $user->can('cms.manage') || $user->hasRole('admin'));
    }

    public function rules(): array
    {
        return [
            'badge' => ['nullable', 'string', 'max:60'],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'cta_label' => ['nullable', 'string', 'max:80'],
        ];
    }
}
