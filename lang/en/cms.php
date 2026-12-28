<?php

declare(strict_types=1);

return [
    'forms' => [
        'not_found' => 'Form not found.',
        'not_published' => 'Form not published or no published revision.',
        'submission_created' => 'Submission created.',
        'sending' => 'Sending...',
        'send' => 'Send',
        'success' => 'Message sent successfully.',
        'error' => 'Failed to send message. Please try again.',
    ],
    'retention_periods' => [
        '30_days' => '30 days / 1 month',
        '2_months' => '2 months',
        '6_months' => '6 months',
        '1_year' => '1 year',
        '2_years' => '2 years',
        '3_years' => '3 years',
    ],
    'errors' => [
        'page_edit_requires_restore' => 'Restore this page before editing it.',
        'archive_not_verified' => 'The page archive is not verified yet.',
        'only_failed_archives_retry' => 'Only failed page archives can be retried.',
        'deleted_page_unavailable' => 'The deleted page for this archive is unavailable.',
        'archive_unavailable' => 'This CMS page archive is unavailable.',
        'archive_checksum_invalid' => 'This CMS page archive failed checksum validation.',
        'archive_password_missing' => 'CMS archive decryption is not configured.',
        'archive_open_failed' => 'The CMS page archive could not be opened.',
        'archive_manifest_mismatch' => 'The CMS page archive manifest does not match its record.',
        'original_page_id_in_use' => 'The original page identifier is already in use.',
        'page_slug_in_use' => 'The archived page slug is already in use.',
        'missing_translation' => 'The archived page is missing required translated content.',
        'invalid_media_metadata' => 'The archived page contains invalid media metadata.',
        'missing_archive_entry' => 'The CMS page archive is missing a required entry.',
        'malformed_archive_entry' => 'The CMS page archive entry is malformed.',
        'archived_media_open_failed' => 'An archived CMS media file could not be opened.',
        'temporary_media_open_failed' => 'A temporary CMS media file could not be opened.',
        'empty_archive_media' => 'An archived CMS media file is empty.',
    ],
];
