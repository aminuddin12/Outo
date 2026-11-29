<?php

namespace App\Http\Requests\Api\v1\System;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSecuritySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('system.security') || $user->hasRole('admin'));
    }

    public function rules(): array
    {
        return [
            'anti_bot_enabled' => ['sometimes', 'boolean'],
            'anti_ddos_enabled' => ['sometimes', 'boolean'],
            'rate_limit_per_minute' => ['sometimes', 'integer', 'min:5', 'max:5000'],
            'burst_limit_per_10s' => ['sometimes', 'integer', 'min:2', 'max:500'],
            'auto_ban_threshold' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'ban_duration_minutes' => ['sometimes', 'integer', 'min:1', 'max:43200'],
            'block_empty_user_agent' => ['sometimes', 'boolean'],
            'require_browser_headers' => ['sometimes', 'boolean'],
            'blocked_user_agents' => ['sometimes', 'array'],
            'blocked_user_agents.*' => ['required', 'string', 'max:120'],
            'allowed_crawler_user_agents' => ['sometimes', 'array'],
            'allowed_crawler_user_agents.*' => ['required', 'string', 'max:120'],
            'whitelisted_ips' => ['sometimes', 'array'],
            'whitelisted_ips.*' => ['required', 'ip'],
            'alert_email' => ['nullable', 'email', 'max:255'],
        ];
    }
}
