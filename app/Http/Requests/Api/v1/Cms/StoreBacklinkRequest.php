<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBacklinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cms.backlinks.manage');
    }

    public function rules(): array
    {
        return [
            'source_url' => ['required', 'url', 'max:2000'],
            'target_url' => ['required', 'url', 'max:2000'],
            'anchor_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'broken'])],
            'clicks' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
