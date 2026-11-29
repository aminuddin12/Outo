<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BackupCompletedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly bool $onlyDatabase,
        public readonly bool $succeeded,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $scope = $this->onlyDatabase ? 'database' : 'full application';
        $status = $this->succeeded ? 'completed successfully' : 'completed with warnings';

        return (new MailMessage)
            ->subject('System Backup Status')
            ->line(sprintf('Your %s backup %s.', $scope, $status));
    }
}
