<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkPublicPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.manage') || $user->hasAnyRole(['admin', 'superadmin']));
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(['publish', 'unpublish', 'need_review', 'draft', 'delete', 'restore', 'assign_navigation'])],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'exists:public_pages,id'],
            'header_navigation_id' => ['nullable', 'integer', 'exists:cms_navigations,id'],
            'footer_navigation_id' => ['nullable', 'integer', 'exists:cms_navigations,id'],
        ];
    }
}
