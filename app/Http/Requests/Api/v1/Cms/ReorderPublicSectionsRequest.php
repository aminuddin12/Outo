<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;

class ReorderPublicSectionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.manage') || $user->hasAnyRole(['admin', 'superadmin']));
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:public_sections,id'],
            'items.*.sort_order' => ['required', 'integer', 'min:0'],
            'items.*.public_page_id' => ['sometimes', 'integer', 'exists:public_pages,id'],
        ];
    }
}
