<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('data_retention.trash_retention_period', null);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('data_retention.trash_retention_period');
    }
};
