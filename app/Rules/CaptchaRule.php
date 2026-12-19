<?php

namespace App\Rules;

use App\Services\Captcha\CaptchaService;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Http\Request;

class CaptchaRule implements Rule
{
    public function __construct(
        private readonly CaptchaService $captchaService,
        private readonly Request $request,
    ) {}

    public function passes($attribute, $value): bool
    {
        if (! $this->captchaService->requiresCaptcha()) {
            return true;
        }

        $result = $this->captchaService->verify(
            $value,
            $this->request->ip()
        );

        return $result['success'] === true;
    }

    public function message(): string
    {
        return __('CAPTCHA verification failed. Please try again.');
    }
}
