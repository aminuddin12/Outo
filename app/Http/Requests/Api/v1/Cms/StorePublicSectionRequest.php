<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.manage') || $user->hasAnyRole(['admin', 'superadmin']));
    }

    public function rules(): array
    {
        return [
            'public_page_id' => ['required', 'integer', 'exists:public_pages,id'],
            'section_key' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', Rule::in(['hero', 'features', 'showcase', 'articles', 'faq', 'cta', 'ad_slot'])],
            'payload' => ['required', 'array'],
            'translations' => ['nullable', 'array'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
