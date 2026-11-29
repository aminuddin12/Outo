<?php

namespace App\Http\Resources;

use App\Settings\SecuritySettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SecuritySettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $settings = $this->resource;
        assert($settings instanceof SecuritySettings);

        return [
            'anti_bot_enabled' => $settings->anti_bot_enabled,
            'anti_ddos_enabled' => $settings->anti_ddos_enabled,
            'rate_limit_per_minute' => $settings->rate_limit_per_minute,
            'burst_limit_per_10s' => $settings->burst_limit_per_10s,
            'auto_ban_threshold' => $settings->auto_ban_threshold,
            'ban_duration_minutes' => $settings->ban_duration_minutes,
            'block_empty_user_agent' => $settings->block_empty_user_agent,
            'require_browser_headers' => $settings->require_browser_headers,
            'blocked_user_agents' => $settings->blocked_user_agents,
            'allowed_crawler_user_agents' => $settings->allowed_crawler_user_agents,
            'whitelisted_ips' => $settings->whitelisted_ips,
            'alert_email' => $settings->alert_email,
        ];
    }
}
