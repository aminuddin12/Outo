<?php

namespace App\Http\Requests\Api\v1\Cms;

use Illuminate\Foundation\Http\FormRequest;

class RestoreBackupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.manage') || $user->hasAnyRole(['admin', 'superadmin']));
    }

    public function rules(): array
    {
        return [
            'pages' => ['required_without:file', 'array', 'min:1'],
            'pages.*.slug' => ['required_with:pages', 'string', 'max:120'],
            'pages.*.title' => ['nullable', 'string', 'max:255'],
            'pages.*.description' => ['nullable', 'string', 'max:1000'],
            'pages.*.meta_title' => ['nullable', 'string', 'max:255'],
            'pages.*.meta_description' => ['nullable', 'string', 'max:500'],
            'pages.*.meta_keywords' => ['nullable', 'string', 'max:255'],
            'pages.*.canonical_url' => ['nullable', 'string', 'max:500'],
            'pages.*.robots' => ['nullable', 'string', 'max:100'],
            'pages.*.og_title' => ['nullable', 'string', 'max:255'],
            'pages.*.og_description' => ['nullable', 'string', 'max:500'],
            'pages.*.og_image' => ['nullable', 'string', 'max:500'],
            'pages.*.structured_data' => ['nullable', 'array'],
            'pages.*.tracking_config' => ['nullable', 'array'],
            'pages.*.status' => ['nullable', 'string', 'max:32'],
            'pages.*.is_published' => ['sometimes', 'boolean'],
            'pages.*.is_nav_visible' => ['sometimes', 'boolean'],
            'pages.*.sort_order' => ['sometimes', 'integer', 'min:0'],
            'pages.*.header_navigation_id' => ['nullable', 'integer'],
            'pages.*.footer_navigation_id' => ['nullable', 'integer'],
            'pages.*.tags' => ['sometimes', 'array'],
            'pages.*.sections' => ['sometimes', 'array'],
            'pages.*.translations' => ['sometimes', 'array'],
            'selected_slugs' => ['sometimes', 'array'],
            'selected_slugs.*' => ['required', 'string', 'max:120'],
            'file' => ['sometimes', 'file', 'mimes:json,txt', 'max:10240'],
        ];
    }
}
