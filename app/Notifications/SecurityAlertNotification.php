<?php

namespace App\Notifications;

use App\Mail\SecurityIncidentMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SecurityAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $ipAddress,
        public readonly string $reason,
        public readonly string $path,
        public readonly int $riskScore,
        public readonly bool $autoBanned,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): SecurityIncidentMail
    {
        return new SecurityIncidentMail(
            ipAddress: $this->ipAddress,
            reason: $this->reason,
            path: $this->path,
            riskScore: $this->riskScore,
            autoBanned: $this->autoBanned,
        );
    }

    public function toArray(object $notifiable): array
    {
        return [
            'ip_address' => $this->ipAddress,
            'reason' => $this->reason,
            'path' => $this->path,
            'risk_score' => $this->riskScore,
            'auto_banned' => $this->autoBanned,
        ];
    }
}
