<?php

namespace App\Http\Requests\Api\v1\Cms;

use App\Models\Cms\CmsNavigation;
use App\Rules\ValidSlugRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCmsNavigationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.manage') || $user->hasAnyRole(['admin', 'superadmin']));
    }

    public function rules(): array
    {
        $navigation = $this->route('cmsNavigation');
        $navigationId = $navigation instanceof CmsNavigation ? $navigation->id : $navigation;

        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'slug' => ['sometimes', 'string', 'max:120', new ValidSlugRule, Rule::unique('cms_navigations', 'slug')->ignore($navigationId)],
            'scope' => ['sometimes', 'string', Rule::in(['combined', 'header', 'footer'])],
            'brand_name' => ['nullable', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'logo_url' => ['nullable', 'string', 'max:500'],
            'nav_items' => ['nullable', 'array'],
            'nav_items.*.id' => ['nullable', 'string', 'max:64'],
            'nav_items.*.title' => ['required_with:nav_items', 'string', 'max:80'],
            'nav_items.*.href' => ['required_with:nav_items', 'string', 'max:255'],
            'nav_items.*.description' => ['nullable', 'string', 'max:255'],
            'nav_items.*.badge' => ['nullable', 'string', 'max:40'],
            'nav_items.*.openInNewTab' => ['sometimes', 'boolean'],
            'cta_actions' => ['nullable', 'array'],
            'cta_actions.*.label' => ['required_with:cta_actions', 'string', 'max:80'],
            'cta_actions.*.href' => ['required_with:cta_actions', 'string', 'max:255'],
            'cta_actions.*.variant' => ['nullable', 'string', 'max:32'],
            'footer_columns' => ['nullable', 'array'],
            'footer_columns.*.id' => ['nullable', 'string', 'max:64'],
            'footer_columns.*.title' => ['required_with:footer_columns', 'string', 'max:80'],
            'footer_columns.*.links' => ['required_with:footer_columns', 'array'],
            'footer_columns.*.links.*.title' => ['required', 'string', 'max:80'],
            'footer_columns.*.links.*.href' => ['required', 'string', 'max:255'],
            'copyright_text' => ['nullable', 'string', 'max:255'],
            'style_variant' => ['sometimes', 'string', Rule::in(['default', 'minimal', 'centered', 'floating'])],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
