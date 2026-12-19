<?php

namespace App\Services\Captcha;

use Illuminate\Support\Facades\Http;

class CaptchaService
{
    public const PROVIDER_NONE = 'none';

    public const PROVIDER_RECAPTCHA = 'recaptcha';

    public const PROVIDER_HCAPTCHA = 'hcaptcha';

    public function isEnabled(): bool
    {
        return config('captcha.provider') !== self::PROVIDER_NONE;
    }

    public function getProvider(): string
    {
        return config('captcha.provider', self::PROVIDER_NONE);
    }

    public function getSiteKey(): ?string
    {
        $provider = $this->getProvider();

        return match ($provider) {
            self::PROVIDER_RECAPTCHA => config('captcha.recaptcha.site_key'),
            self::PROVIDER_HCAPTCHA => config('captcha.hcaptcha.site_key'),
            default => null,
        };
    }

    public function verify(string $token, ?string $remoteIp = null): array
    {
        $provider = $this->getProvider();

        if ($provider === self::PROVIDER_NONE) {
            return [
                'success' => true,
                'provider' => 'none',
                'score' => null,
                'message' => 'CAPTCHA disabled.',
            ];
        }

        if (blank($token)) {
            return [
                'success' => false,
                'provider' => $provider,
                'score' => null,
                'message' => 'CAPTCHA token is required.',
            ];
        }

        $secretKey = match ($provider) {
            self::PROVIDER_RECAPTCHA => config('captcha.recaptcha.secret_key'),
            self::PROVIDER_HCAPTCHA => config('captcha.hcaptcha.secret_key'),
            default => null,
        };

        $verifyUrl = match ($provider) {
            self::PROVIDER_RECAPTCHA => config('captcha.recaptcha.verify_url'),
            self::PROVIDER_HCAPTCHA => config('captcha.hcaptcha.verify_url'),
            default => null,
        };

        if (blank($secretKey) || blank($verifyUrl)) {
            return [
                'success' => false,
                'provider' => $provider,
                'score' => null,
                'message' => 'CAPTCHA secret key not configured.',
            ];
        }

        $response = Http::post($verifyUrl, [
            'secret' => $secretKey,
            'response' => $token,
            'remoteip' => $remoteIp,
        ])->json();

        $success = (bool) ($response['success'] ?? false);
        $score = $response['score'] ?? null;
        $hostname = $response['hostname'] ?? null;

        $message = match ($provider) {
            self::PROVIDER_RECAPTCHA => $success
                ? 'CAPTCHA verified.'
                : 'CAPTCHA verification failed.',
            self::PROVIDER_HCAPTCHA => $success
                ? 'CAPTCHA verified.'
                : 'CAPTCHA verification failed.',
            default => 'CAPTCHA verification skipped.',
        };

        // reCAPTCHA v3 score check
        if ($provider === self::PROVIDER_RECAPTCHA && $score !== null) {
            $minScore = (float) config('captcha.min_score', 0.5);
            if ((float) $score < $minScore) {
                $success = false;
                $message = 'CAPTCHA score too low.';
            }
        }

        return [
            'success' => $success,
            'provider' => $provider,
            'score' => $score,
            'hostname' => $hostname,
            'message' => $message,
        ];
    }

    public function requiresCaptcha(): bool
    {
        return $this->isEnabled();
    }
}
