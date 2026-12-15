<?php

declare(strict_types=1);

return [
    'retention_periods' => [
        '30_days' => '30日 / 1か月',
        '2_months' => '2か月',
        '6_months' => '6か月',
        '1_year' => '1年',
        '2_years' => '2年',
        '3_years' => '3年',
    ],
    'errors' => [
        'page_edit_requires_restore' => '編集する前に、このページを復元してください。',
        'archive_not_verified' => 'ページのアーカイブはまだ検証されていません。',
        'only_failed_archives_retry' => '失敗したページアーカイブのみ再試行できます。',
        'deleted_page_unavailable' => 'このアーカイブに対応する削除済みページは利用できません。',
        'archive_unavailable' => 'この CMS ページアーカイブは利用できません。',
        'archive_checksum_invalid' => 'CMS ページアーカイブのチェックサム検証に失敗しました。',
        'archive_password_missing' => 'CMS アーカイブの復号が設定されていません。',
        'archive_open_failed' => 'CMS ページアーカイブを開けませんでした。',
        'archive_manifest_mismatch' => 'CMS ページアーカイブのマニフェストが記録と一致しません。',
        'original_page_id_in_use' => '元のページ ID はすでに使用されています。',
        'page_slug_in_use' => 'アーカイブされたページのスラッグはすでに使用されています。',
        'missing_translation' => 'ページアーカイブに必須の翻訳がありません。',
        'invalid_media_metadata' => 'ページアーカイブのメディアメタデータが無効です。',
        'missing_archive_entry' => 'CMS ページアーカイブに必須のエントリがありません。',
        'malformed_archive_entry' => 'CMS ページアーカイブのエントリ形式が正しくありません。',
        'archived_media_open_failed' => 'アーカイブ内の CMS メディアファイルを開けませんでした。',
        'temporary_media_open_failed' => '一時 CMS メディアファイルを開けませんでした。',
        'empty_archive_media' => 'アーカイブ内の CMS メディアファイルが空です。',
    ],
];
