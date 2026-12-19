<?php

namespace App\Helpers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class IpFingerprintHelper
{
    public static function resolveIp(Request $request): string
    {
        return $request->ip() ?: '0.0.0.0';
    }

    public static function hashIp(string $ipAddress): string
    {
        $salt = (string) config('app.key', 'outo-fingerprint');

        return hash_hmac('sha256', $ipAddress, $salt);
    }

    public static function maskIp(?string $ipAddress): string
    {
        if ($ipAddress === null || $ipAddress === '') {
            return '-';
        }

        if (str_contains($ipAddress, '.')) {
            $parts = explode('.', $ipAddress);
            if (count($parts) === 4) {
                return $parts[0].'.'.$parts[1].'.'.$parts[2].'.xxx';
            }
        }

        if (str_contains($ipAddress, ':')) {
            $parts = explode(':', $ipAddress);
            array_splice($parts, -4, 4, ['xxxx', 'xxxx', 'xxxx', 'xxxx']);

            return implode(':', $parts);
        }

        return Str::limit($ipAddress, 18, '...');
    }

    public static function userAgentSignature(Request $request): string
    {
        return trim((string) $request->userAgent());
    }
}
