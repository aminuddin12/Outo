<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class CmsDataRetentionSettings extends Settings
{
    public ?string $trash_retention_period;

    public static function group(): string
    {
        return 'data_retention';
    }
}
