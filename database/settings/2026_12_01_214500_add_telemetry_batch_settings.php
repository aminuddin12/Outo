<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('public_cms.telemetry_batching_enabled')) {
            $this->migrator->add('public_cms.telemetry_batching_enabled', true);
        }
        if (! $this->migrator->exists('public_cms.telemetry_flush_interval_seconds')) {
            $this->migrator->add('public_cms.telemetry_flush_interval_seconds', 300);
        }
        if (! $this->migrator->exists('public_cms.telemetry_idle_timeout_seconds')) {
            $this->migrator->add('public_cms.telemetry_idle_timeout_seconds', 60);
        }
    }
};
