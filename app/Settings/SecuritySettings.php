<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SecuritySettings extends Settings
{
    public bool $anti_bot_enabled;

    public bool $anti_ddos_enabled;

    public int $rate_limit_per_minute;

    public int $burst_limit_per_10s;

    public int $auto_ban_threshold;

    public int $ban_duration_minutes;

    public bool $block_empty_user_agent;

    public bool $require_browser_headers;

    public array $blocked_user_agents;

    public array $allowed_crawler_user_agents;

    public array $whitelisted_ips;

    public ?string $alert_email;

    public static function group(): string
    {
        return 'security';
    }
}
