<?php

namespace App\Jobs;

use App\Notifications\BackupCompletedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;

class RunSystemBackupJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly bool $onlyDatabase = true,
        public readonly ?string $notifyEmail = null,
    ) {}

    public function handle(): void
    {
        $options = ['--disable-notifications' => true];

        if ($this->onlyDatabase) {
            $options['--only-db'] = true;
        }

        $exitCode = Artisan::call('backup:run', $options);

        activity('system')
            ->withProperties([
                'only_db' => $this->onlyDatabase,
                'exit_code' => $exitCode,
            ])
            ->log('System backup triggered');

        if ($this->notifyEmail !== null && $this->notifyEmail !== '') {
            Notification::route('mail', $this->notifyEmail)
                ->notify(new BackupCompletedNotification($this->onlyDatabase, $exitCode === 0));
        }
    }
}
