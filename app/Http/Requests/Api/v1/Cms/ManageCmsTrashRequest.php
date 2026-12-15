<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;

class ManageCmsTrashRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && (
            $user->hasRole('superadmin')
            || $user->can('cms.retention.manage')
            || $user->can('cms.manage')
        );
    }

    public function rules(): array
    {
        return [];
    }
}
