<?php

namespace App\Helpers;

use Illuminate\Support\Str;

class SlugHelper
{
    public static function normalize(string $slug): string
    {
        $trimmed = trim($slug, "/ \t\n\r\0\x0B");

        if ($trimmed === '') {
            return 'home';
        }

        return Str::lower($trimmed);
    }

    public static function isReserved(string $slug): bool
    {
        $reserved = [
            'api',
            'up',
            'cms',
            'main',
            'settings',
            'cp-settings',
            'dashboard',
            'login',
            'register',
            'logout',
            'forgot-password',
            'reset-password',
            'two-factor-challenge',
            'user',
            'passkeys',
            'storage',
            'sitemap.xml',
            'telescope',
            'ads',
        ];

        return in_array(self::normalize($slug), $reserved, true);
    }
}
