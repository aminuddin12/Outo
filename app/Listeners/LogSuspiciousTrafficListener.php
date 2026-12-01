<?php

namespace App\Listeners;

use App\Events\SuspiciousTrafficDetected;
use App\Helpers\IpFingerprintHelper;
use App\Models\System\PublicVisitLog;
use App\Notifications\SecurityAlertNotification;
use App\Services\Analitics\VisitorEnrichmentService;
use App\Settings\SecuritySettings;
use Illuminate\Support\Facades\Notification;

class LogSuspiciousTrafficListener
{
    public function __construct(
        private readonly SecuritySettings $securitySettings,
        private readonly VisitorEnrichmentService $visitorEnrichmentService,
    ) {}

    public function handle(SuspiciousTrafficDetected $event): void
    {
        $ua = $this->visitorEnrichmentService->parseUserAgent($event->userAgent);

        PublicVisitLog::query()->create([
            'page_slug' => trim($event->path, '/') ?: 'home',
            'resolved_slug' => trim($event->path, '/') ?: 'home',
            'ip_address' => $event->ipAddress,
            'ip_hash' => IpFingerprintHelper::hashIp($event->ipAddress),
            'user_agent' => $event->userAgent !== '' ? $event->userAgent : null,
            'referer' => null,
            'device_type' => $ua['device_type'],
            'browser' => $ua['browser'],
            'os' => $ua['os'],
            'language' => app()->getLocale(),
            'action_name' => 'blocked_request',
            'is_bot' => true,
            'is_blocked' => true,
            'block_reason' => $event->reason,
            'risk_score' => $event->riskScore,
            'status_code' => $event->autoBanned ? 429 : 403,
            'visited_at' => now(),
        ]);

        activity('security')
            ->withProperties([
                'ip_address' => $event->ipAddress,
                'reason' => $event->reason,
                'path' => $event->path,
                'risk_score' => $event->riskScore,
                'auto_banned' => $event->autoBanned,
            ])
            ->log('Blocked suspicious public traffic');

        $alertEmail = $this->securitySettings->alert_email;

        if ($event->autoBanned && $alertEmail !== null && $alertEmail !== '') {
            Notification::route('mail', $alertEmail)
                ->notify(new SecurityAlertNotification(
                    ipAddress: $event->ipAddress,
                    reason: $event->reason,
                    path: $event->path,
                    riskScore: $event->riskScore,
                    autoBanned: $event->autoBanned,
                ));
        }
    }
}
