<?php

namespace App\Services\Security;

use App\Events\SuspiciousTrafficDetected;
use App\Exceptions\SecurityBlockedException;
use App\Helpers\IpFingerprintHelper;
use App\Models\System\BlockedIp;
use App\Settings\SecuritySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class BotProtectionService
{
    public function __construct(
        private readonly SecuritySettings $settings,
    ) {}

    public function inspect(Request $request): array
    {
        $ipAddress = IpFingerprintHelper::resolveIp($request);

        if (in_array($ipAddress, $this->settings->whitelisted_ips, true)) {
            return ['is_bot' => false, 'risk_score' => 0];
        }

        $userAgent = IpFingerprintHelper::userAgentSignature($request);
        $path = $request->path();

        $blockedRecord = BlockedIp::query()
            ->active()
            ->where('ip_address', $ipAddress)
            ->first();

        if ($blockedRecord instanceof BlockedIp) {
            $blockedRecord->increment('hit_count');
            $blockedRecord->update(['last_seen_at' => now()]);

            SuspiciousTrafficDetected::dispatch(
                ipAddress: $ipAddress,
                reason: 'ip_blocked',
                userAgent: $userAgent,
                path: $path,
                riskScore: 100,
                autoBanned: false,
            );

            throw new SecurityBlockedException(
                'Access denied for this IP address.',
                'ip_blocked',
                403,
            );
        }

        if ($this->settings->anti_bot_enabled) {
            $this->inspectBotSignals($request, $ipAddress, $userAgent, $path);
        }

        if ($this->settings->anti_ddos_enabled) {
            $this->inspectDdosLimits($ipAddress, $userAgent, $path);
        }

        return [
            'is_bot' => false,
            'risk_score' => 0,
        ];
    }

    private function inspectBotSignals(
        Request $request,
        string $ipAddress,
        string $userAgent,
        string $path,
    ): void {
        if ($this->settings->block_empty_user_agent && $userAgent === '') {
            $this->flagSuspicious($ipAddress, $userAgent, $path, 'empty_user_agent', 90, 403);
        }

        $lowerUa = Str::lower($userAgent);
        $isAllowlisted = false;

        foreach ($this->settings->allowed_crawler_user_agents as $allowedPattern) {
            if ($allowedPattern !== '' && str_contains($lowerUa, Str::lower((string) $allowedPattern))) {
                $isAllowlisted = true;
                break;
            }
        }

        if (! $isAllowlisted) {
            foreach ($this->settings->blocked_user_agents as $blockedPattern) {
                if ($blockedPattern !== '' && str_contains($lowerUa, Str::lower((string) $blockedPattern))) {
                    $this->flagSuspicious($ipAddress, $userAgent, $path, 'bot_user_agent', 85, 403);
                }
            }
        }

        foreach (['x-scrapy', 'x-bot', 'x-crawler', 'x-automation', 'x-sqlmap'] as $suspiciousHeader) {
            if ($request->headers->has($suspiciousHeader)) {
                $this->flagSuspicious($ipAddress, $userAgent, $path, 'suspicious_header', 95, 403);
            }
        }

        if ($this->settings->require_browser_headers) {
            $hasAccept = trim((string) $request->header('Accept', '')) !== '';
            $hasLanguage = trim((string) $request->header('Accept-Language', '')) !== '';

            if (! $hasAccept || ! $hasLanguage) {
                $this->flagSuspicious($ipAddress, $userAgent, $path, 'missing_browser_headers', 65, 403);
            }
        }
    }

    private function inspectDdosLimits(string $ipAddress, string $userAgent, string $path): void
    {
        $burstKey = 'ddos:burst:'.$ipAddress;

        if (RateLimiter::tooManyAttempts($burstKey, $this->settings->burst_limit_per_10s)) {
            $autoBanned = $this->recordStrike($ipAddress, $userAgent, 'ddos_burst', true);

            SuspiciousTrafficDetected::dispatch(
                ipAddress: $ipAddress,
                reason: 'ddos_burst',
                userAgent: $userAgent,
                path: $path,
                riskScore: 100,
                autoBanned: $autoBanned,
            );

            throw new SecurityBlockedException(
                'Too many requests detected in a short burst.',
                'ddos_burst',
                429,
                RateLimiter::availableIn($burstKey),
            );
        }

        RateLimiter::hit($burstKey, 10);

        $minuteKey = 'ddos:minute:'.$ipAddress;

        if (RateLimiter::tooManyAttempts($minuteKey, $this->settings->rate_limit_per_minute)) {
            $autoBanned = $this->recordStrike($ipAddress, $userAgent, 'ddos_rate_limit');

            SuspiciousTrafficDetected::dispatch(
                ipAddress: $ipAddress,
                reason: 'ddos_rate_limit',
                userAgent: $userAgent,
                path: $path,
                riskScore: 95,
                autoBanned: $autoBanned,
            );

            throw new SecurityBlockedException(
                'Rate limit exceeded.',
                'ddos_rate_limit',
                429,
                RateLimiter::availableIn($minuteKey),
            );
        }

        RateLimiter::hit($minuteKey, 60);
    }

    private function flagSuspicious(
        string $ipAddress,
        string $userAgent,
        string $path,
        string $reason,
        int $riskScore,
        int $statusCode,
    ): never {
        $autoBanned = $this->recordStrike($ipAddress, $userAgent, $reason);

        SuspiciousTrafficDetected::dispatch(
            ipAddress: $ipAddress,
            reason: $reason,
            userAgent: $userAgent,
            path: $path,
            riskScore: $riskScore,
            autoBanned: $autoBanned,
        );

        throw new SecurityBlockedException(
            'Automated or suspicious traffic is not permitted.',
            $reason,
            $statusCode,
        );
    }

    private function recordStrike(
        string $ipAddress,
        string $userAgent,
        string $reason,
        bool $immediateBan = false,
    ): bool {
        $cacheKey = 'security:strikes:'.$ipAddress;
        $strikes = (int) Cache::get($cacheKey, 0) + 1;
        Cache::put($cacheKey, $strikes, now()->addMinutes($this->settings->ban_duration_minutes));

        if (! $immediateBan && $strikes < $this->settings->auto_ban_threshold) {
            return false;
        }

        BlockedIp::query()->updateOrCreate(
            ['ip_address' => $ipAddress],
            [
                'reason' => $reason,
                'user_agent' => $userAgent !== '' ? $userAgent : null,
                'hit_count' => $strikes,
                'is_permanent' => false,
                'blocked_until' => now()->addMinutes($this->settings->ban_duration_minutes),
                'last_seen_at' => now(),
            ],
        );

        return true;
    }
}
