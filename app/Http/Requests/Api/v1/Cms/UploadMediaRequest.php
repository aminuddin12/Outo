<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.manage') || $user->hasAnyRole(['admin', 'superadmin']));
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,svg,gif,mp4,webm,mov,m4v', 'max:25600'],
            'collection' => ['sometimes', 'string', Rule::in(['og_image', 'og_video', 'gallery', 'creative'])],
            'name' => ['sometimes', 'string', 'max:255'],
            'public_page_id' => ['sometimes', 'integer', 'exists:public_pages,id'],
        ];
    }
}
