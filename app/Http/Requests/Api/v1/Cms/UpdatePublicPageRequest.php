<?php

namespace App\Http\Requests\Api\v1\Cms;

use App\Models\Cms\PublicPage;
use App\Rules\SafeUrlRule;
use App\Rules\ValidSlugRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePublicPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.manage') || $user->hasAnyRole(['admin', 'superadmin']));
    }

    public function rules(): array
    {
        $page = $this->route('publicPage');
        $pageId = $page instanceof PublicPage ? $page->id : $page;

        return [
            'slug' => ['sometimes', 'string', 'max:120', new ValidSlugRule, Rule::unique('public_pages', 'slug')->ignore($pageId)],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'canonical_url' => ['nullable', 'string', 'max:500', new SafeUrlRule],
            'robots' => ['sometimes', 'string', 'max:100'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500', new SafeUrlRule],
            'structured_data' => ['nullable', 'array'],
            'tracking_config' => ['nullable', 'array'],
            'is_published' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'string', Rule::in(['published', 'need_review', 'draft'])],
            'is_nav_visible' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'header_navigation_id' => ['nullable', 'integer', 'exists:cms_navigations,id'],
            'footer_navigation_id' => ['nullable', 'integer', 'exists:cms_navigations,id'],
            'translations' => ['sometimes', 'array'],
            'translations.*' => ['sometimes', 'array'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['required', 'string', 'max:60'],
            'sections' => ['sometimes', 'array'],
            'sections.*.section_key' => ['required_with:sections', 'string', 'max:120'],
            'sections.*.type' => ['required_with:sections', 'string', Rule::in(['hero', 'features', 'showcase', 'articles', 'faq', 'cta', 'ad_slot'])],
            'sections.*.payload' => ['required_with:sections', 'array'],
            'sections.*.translations' => ['sometimes', 'array'],
            'sections.*.sort_order' => ['sometimes', 'integer', 'min:0'],
            'sections.*.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
