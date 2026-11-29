<?php

namespace App\Helpers;

use Illuminate\Http\Request;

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

    public static function userAgentSignature(Request $request): string
    {
        return trim((string) $request->userAgent());
    }
}
