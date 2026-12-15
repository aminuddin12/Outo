<?php

return [
    'trash_retention_period' => env('CMS_TRASH_RETENTION_PERIOD', '30_days'),
    'trash_retention_period_source' => env('CMS_TRASH_RETENTION_PERIOD') === null ? 'default' : 'environment',
    'trash_archive_retention_days' => (int) env('CMS_TRASH_ARCHIVE_RETENTION_DAYS', 1460),
    'trash_archive_disk' => 'cms-archives',
    'trash_archive_password' => env('CMS_TRASH_ARCHIVE_PASSWORD'),
];
