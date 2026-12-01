<?php

namespace App\Http\Requests\Api\v1\Public;

use Illuminate\Foundation\Http\FormRequest;

class StorePublicTelemetryBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'events' => ['required', 'array', 'min:1', 'max:100'],
            ...StorePublicTelemetryRequest::itemRules('events.*.'),
        ];
    }
}
