<?php

namespace App\Http\Requests\Api\v1\Public;

use App\Rules\CaptchaRule;
use App\Services\Captcha\CaptchaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StorePublicFormSubmissionRequest extends FormRequest
{
    public function __construct(
        private readonly CaptchaService $captchaService,
    ) {}

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'submission_token' => ['sometimes', 'string', 'max:191'],
            'field_data' => ['sometimes', 'array'],
            'field_data.*' => ['sometimes', 'string'],
            'pii_data' => ['sometimes', 'array'],
            'pii_data.*' => ['sometimes', 'string'],
            'ip_hash' => ['sometimes', 'nullable', 'string', 'max:255'],
            'consent_version' => ['sometimes', 'nullable', 'string', 'max:40'],
            'consent_given_at' => ['sometimes', 'nullable', 'date'],
            'files.*' => ['sometimes', 'file', 'max:10240'],
        ];

        if ($this->captchaService->requiresCaptcha()) {
            $rules['captcha_token'] = ['required', new CaptchaRule($this->captchaService, $this)];
        }

        return $rules;
    }

    public function validated($key = null, $default = null): array
    {
        $validated = parent::validated();

        $formSlug = $this->route('form');

        if (! filled($validated['submission_token'] ?? null)) {
            $validated['submission_token'] = (string) Str::uuid();
        }

        return $validated;
    }
}
