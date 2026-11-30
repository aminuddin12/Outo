<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;

class ExportBackupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.view') || $user->hasAnyRole(['admin', 'superadmin']));
    }

    public function rules(): array
    {
        return [
            'ids' => ['sometimes', 'array'],
            'ids.*' => ['required', 'integer', 'exists:public_pages,id'],
        ];
    }
}
