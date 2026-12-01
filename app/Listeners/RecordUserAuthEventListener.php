<?php

namespace App\Listeners;

use App\Helpers\IpFingerprintHelper;
use App\Models\Cms\PublicPageEvent;
use App\Models\System\UserAuthLog;
use App\Models\User\User;
use App\Services\Analitics\VisitorEnrichmentService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Schema;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;

class RecordUserAuthEventListener
{
    public function __construct(
        private readonly VisitorEnrichmentService $visitorEnrichmentService,
    ) {}

    public function handle(object $event): void
    {
        if (! Schema::hasTable('user_auth_logs')) {
            return;
        }

        $request = request();
        $enrichment = $this->visitorEnrichmentService->fromRequest($request);
        $ipAddress = IpFingerprintHelper::resolveIp($request);

        [$userId, $email, $eventType, $status, $metadata] = match (true) {
            $event instanceof Login => [
                $event->user instanceof User ? $event->user->id : null,
                $event->user instanceof User ? $event->user->email : null,
                'login',
                'success',
                ['guard' => $event->guard, 'remember' => $event->remember],
            ],
            $event instanceof Logout => [
                $event->user instanceof User ? $event->user->id : null,
                $event->user instanceof User ? $event->user->email : null,
                'logout',
                'success',
                ['guard' => $event->guard],
            ],
            $event instanceof Failed => [
                $event->user instanceof User ? $event->user->id : null,
                $event->credentials['email'] ?? ($event->user instanceof User ? $event->user->email : null),
                'failed_login',
                'failed',
                ['guard' => $event->guard],
            ],
            $event instanceof Registered => [
                $event->user instanceof User ? $event->user->id : null,
                $event->user instanceof User ? $event->user->email : null,
                'registered',
                'success',
                [],
            ],
            $event instanceof PasswordReset => [
                $event->user instanceof User ? $event->user->id : null,
                $event->user instanceof User ? $event->user->email : null,
                'password_reset',
                'success',
                [],
            ],
            $event instanceof Lockout => [
                null,
                is_string($event->request->input('email')) ? $event->request->input('email') : null,
                'lockout',
                'blocked',
                [],
            ],
            $event instanceof TwoFactorAuthenticationEnabled => [
                $event->user instanceof User ? $event->user->id : null,
                $event->user instanceof User ? $event->user->email : null,
                'two_factor_enabled',
                'success',
                [],
            ],
            $event instanceof TwoFactorAuthenticationDisabled => [
                $event->user instanceof User ? $event->user->id : null,
                $event->user instanceof User ? $event->user->email : null,
                'two_factor_disabled',
                'warning',
                [],
            ],
            default => [null, null, null, null, []],
        };

        if ($eventType === null) {
            return;
        }

        UserAuthLog::query()->create([
            'user_id' => $userId,
            'email' => $email,
            'event_type' => $eventType,
            'status' => $status,
            'ip_address' => $ipAddress,
            'user_agent' => $enrichment['user_agent'],
            'device_type' => $enrichment['device_type'],
            'browser' => $enrichment['browser'],
            'os' => $enrichment['os'],
            'country_code' => $enrichment['country_code'],
            'country_name' => $enrichment['country_name'],
            'city' => $enrichment['city'],
            'latitude' => $enrichment['latitude'],
            'longitude' => $enrichment['longitude'],
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);

        if (in_array($eventType, ['login', 'registered'], true) && Schema::hasTable('public_page_events')) {
            PublicPageEvent::query()->create([
                'session_id' => $request->hasSession() ? $request->session()->getId() : null,
                'user_id' => $userId,
                'slug' => $eventType === 'registered' ? 'register' : 'login',
                'event_type' => $eventType === 'registered' ? 'auth_register' : 'auth_login',
                'target_label' => $email ?: 'account',
                'duration_ms' => 0,
                'device_type' => $enrichment['device_type'],
                'locale' => $enrichment['language'],
                'continent' => $enrichment['continent'],
                'ip_address' => $ipAddress,
                'ip_hash' => IpFingerprintHelper::hashIp($ipAddress),
                'user_agent' => $enrichment['user_agent'],
                'browser' => $enrichment['browser'],
                'os' => $enrichment['os'],
                'country_code' => $enrichment['country_code'],
                'country_name' => $enrichment['country_name'],
                'region_name' => $enrichment['region_name'],
                'city' => $enrichment['city'],
                'district' => $enrichment['district'],
                'village' => $enrichment['village'],
                'latitude' => $enrichment['latitude'],
                'longitude' => $enrichment['longitude'],
                'accuracy_meters' => $enrichment['accuracy_meters'],
                'geo_source' => $enrichment['geo_source'],
                'geo_permission' => $enrichment['geo_permission'],
                'timezone' => $enrichment['timezone'],
                'screen_resolution' => $enrichment['screen_resolution'],
                'metadata' => $metadata,
                'occurred_at' => now(),
            ]);
        }

        activity('auth')
            ->withProperties([
                'event_type' => $eventType,
                'status' => $status,
                'email' => $email,
                'ip_address' => $ipAddress,
            ])
            ->log('User authentication event: '.$eventType);
    }
}
