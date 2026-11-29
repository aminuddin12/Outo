<?php

namespace App\Http\Requests\Api\v1\Main;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePanelLayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'layout_mode' => ['sometimes', 'string', Rule::in(['grid', 'stacked'])],
            'columns' => ['sometimes', 'integer', Rule::in([6, 12])],
            'density' => ['sometimes', 'string', Rule::in(['compact', 'comfortable', 'relaxed'])],
            'widgets' => ['required', 'array', 'min:1'],
            'widgets.*.id' => ['required', 'string', 'max:64'],
            'widgets.*.type' => ['required', 'string', Rule::in(['kpi_cards', 'table', 'chart', 'feature_cards', 'editor'])],
            'widgets.*.title' => ['required', 'string', 'max:120'],
            'widgets.*.visible' => ['required', 'boolean'],
            'widgets.*.order' => ['required', 'integer', 'min:1', 'max:50'],
            'widgets.*.colSpan' => ['required', 'integer', Rule::in([3, 4, 5, 6, 7, 8, 9, 12])],
            'widgets.*.size' => ['required', 'string', Rule::in(['compact', 'normal', 'tall'])],
            'widgets.*.variant' => ['required', 'string', 'max:40'],
            'widgets.*.dataSource' => ['sometimes', 'nullable', 'string', 'max:64'],
            'widgets.*.cardShape' => ['sometimes', 'nullable', 'string', Rule::in(['rounded', 'square', 'pill', 'soft'])],
            'widgets.*.cardGroup' => ['sometimes', 'nullable', 'string', 'max:64'],
            'widgets.*.maxItems' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:24'],
            'widgets.*.cardOrder' => ['sometimes', 'nullable', 'array'],
            'widgets.*.cardOrder.*' => ['required_with:widgets.*.cardOrder', 'string', 'max:120'],
            'widgets.*.tableConfig' => ['sometimes', 'nullable', 'array'],
        ];
    }
}
