<?php

namespace App\Http\Requests\Api\v1\Cms;

use App\Models\Cms\PublicAdSlot;
use App\Rules\SafeUrlRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('cms.ads') || $user->can('cms.manage') || $user->hasRole('admin'));
    }

    public function rules(): array
    {
        $adSlot = $this->route('adSlot');
        $slotId = $adSlot instanceof PublicAdSlot ? $adSlot->id : $adSlot;

        return [
            'key' => ['sometimes', 'string', 'max:120', Rule::unique('public_ad_slots', 'key')->ignore($slotId)],
            'name' => ['sometimes', 'string', 'max:255'],
            'placement' => ['sometimes', 'string', Rule::in(['header_banner', 'between_sections', 'sidebar', 'footer_banner', 'inline'])],
            'format' => ['sometimes', 'string', Rule::in(['banner', 'card', 'native', 'leaderboard'])],
            'page_slug' => ['nullable', 'string', 'max:120'],
            'badge' => ['nullable', 'string', 'max:60'],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'target_url' => ['sometimes', 'string', 'max:500', new SafeUrlRule],
            'image_url' => ['nullable', 'string', 'max:500', new SafeUrlRule],
            'sponsor_name' => ['nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'priority' => ['sometimes', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }
}
