<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePublicSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.manage') || $user->hasAnyRole(['admin', 'superadmin']));
    }

    public function rules(): array
    {
        return [
            'public_page_id' => ['sometimes', 'integer', 'exists:public_pages,id'],
            'section_key' => ['sometimes', 'string', 'max:120'],
            'type' => ['sometimes', 'string', Rule::in(['hero', 'features', 'showcase', 'articles', 'faq', 'cta', 'ad_slot'])],
            'payload' => ['sometimes', 'array'],
            'translations' => ['nullable', 'array'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
