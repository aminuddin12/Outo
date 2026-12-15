<?php

namespace App\Http\Middleware;

use App\Models\System\ApiPlatform;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidApiPlatformAccess
{
    public function handle(Request $request, Closure $next, string $requiredScope): Response
    {
        $requesterHash = hash('sha256', (string) ($request->ip() ?? 'unknown'));
        $publicKey = $request->header('X-Public-Key');
        $authenticationKey = 'api-platform-auth:'.$requesterHash;

        if (RateLimiter::tooManyAttempts($authenticationKey, 20)) {
            return $this->rateLimitedResponse(RateLimiter::availableIn($authenticationKey));
        }

        $secretKey = $request->header('X-Secret-Key');

        if (
            ! is_string($publicKey)
            || $publicKey === ''
            || mb_strlen($publicKey) > 100
            || ! is_string($secretKey)
            || $secretKey === ''
            || mb_strlen($secretKey) > 512
        ) {
            RateLimiter::hit($authenticationKey, 60);

            return response()->json(['message' => __('api_platform.errors.credentials_required')], 401);
        }

        $platform = ApiPlatform::query()->where('public_key', $publicKey)->first();

        if ($platform !== null) {
            $request->attributes->set(ApiPlatform::ATTRIBUTE_KEY, $platform);
            $request->attributes->set('api_platform_id', $platform->id);
        }

        if (
            $platform === null
            || $platform->revoked_at !== null
            || $this->isExpired($platform->getAttribute('expires_at'))
            || ! Hash::check($secretKey, $platform->secret_hash)
        ) {
            RateLimiter::hit($authenticationKey, 60);

            return response()->json(['message' => __('api_platform.errors.credentials_invalid')], 401);
        }

        $platformRateKey = 'api-platform:'.$platform->id;
        $platformRateLimit = max(1, $platform->rate_limit_per_minute);

        if (RateLimiter::tooManyAttempts($platformRateKey, $platformRateLimit)) {
            return $this->rateLimitedResponse(RateLimiter::availableIn($platformRateKey));
        }

        RateLimiter::hit($platformRateKey, 60);

        $platformScopes = $platform->getAttribute('scopes');

        if (! is_array($platformScopes) || ! in_array($requiredScope, $platformScopes, true)) {
            return response()->json(['message' => __('api_platform.errors.scope_denied')], 403);
        }

        try {
            if (Cache::store('database')->add('api-platform-last-used:'.$platform->id, true, 300)) {
                ApiPlatform::query()
                    ->whereKey($platform->id)
                    ->update(['last_used_at' => now()]);
            }
        } catch (\Throwable) {
        }

        return $next($request);
    }

    private function isExpired(mixed $value): bool
    {
        if ($value instanceof CarbonInterface) {
            return $value->isPast();
        }

        return is_string($value) && CarbonImmutable::parse($value)->isPast();
    }

    private function rateLimitedResponse(int $retryAfter): Response
    {
        return response()->json(
            ['message' => __('api_platform.errors.rate_limited')],
            429,
            ['Retry-After' => (string) $retryAfter],
        );
    }
}
