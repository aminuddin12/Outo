<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CAPTCHA Provider
    |--------------------------------------------------------------------------
    |
    | Supported providers: 'none', 'recaptcha', 'hcaptcha'.
    | Set to 'none' to disable CAPTCHA validation entirely.
    |
    */

    'provider' => env('CAPTCHA_PROVIDER', 'none'),

    /*
    |--------------------------------------------------------------------------
    | reCAPTCHA Configuration (Google)
    |--------------------------------------------------------------------------
    */

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY', ''),
        'secret_key' => env('RECAPTCHA_SECRET_KEY', ''),
        'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
    ],

    /*
    |--------------------------------------------------------------------------
    | hCaptcha Configuration
    |--------------------------------------------------------------------------
    */

    'hcaptcha' => [
        'site_key' => env('HCAPTCHA_SITE_KEY', ''),
        'secret_key' => env('HCAPTCHA_SECRET_KEY', ''),
        'verify_url' => 'https://hcaptcha.com/siteverify',
    ],

    /*
    |--------------------------------------------------------------------------
    | CAPTCHA Action / Context
    |--------------------------------------------------------------------------
    |
    | Action name used for reCAPTCHA v3 scoring.
    |
    */

    'action' => 'form_submission',

    /*
    |--------------------------------------------------------------------------
    | Minimum Score for reCAPTCHA v3
    |--------------------------------------------------------------------------
    |
    | Score between 0.0 (bot) and 1.0 (human). Below this value, submission
    | is rejected.
    |
    */

    'min_score' => 0.5,

];
