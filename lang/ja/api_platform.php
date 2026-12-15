<?php

declare(strict_types=1);

return [
    'secret_shown_once' => 'このSecret Keyを利用先プラットフォームの環境変数に保存してください。このキーは再表示されません。',
    'errors' => [
        'credentials_required' => 'Public KeyとSecret Keyの両方が必要です。',
        'credentials_invalid' => 'API認証情報が無効、期限切れ、または取り消されています。',
        'scope_denied' => 'このAPIプラットフォームにはコンテンツへのアクセス権がありません。',
        'rate_limited' => 'APIプラットフォームのリクエスト上限に達しました。',
        'content_not_found' => '公開済みコンテンツが見つかりません。',
        'revoked_cannot_rotate' => '取り消し済みのAPIプラットフォームではSecret Keyをローテーションできません。',
        'expired_cannot_rotate' => '期限切れのAPIプラットフォームではSecret Keyをローテーションできません。',
    ],
];
