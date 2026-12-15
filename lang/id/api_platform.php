<?php

declare(strict_types=1);

return [
    'secret_shown_once' => 'Salin Secret Key ini ke environment platform pemakai sekarang. Kunci ini tidak dapat dilihat kembali.',
    'errors' => [
        'credentials_required' => 'Public Key dan Secret Key wajib dikirim bersama.',
        'credentials_invalid' => 'Credential API tidak valid, kedaluwarsa, atau telah dicabut.',
        'scope_denied' => 'Platform API tidak memiliki izin untuk mengakses konten ini.',
        'rate_limited' => 'Batas request platform API telah tercapai.',
        'content_not_found' => 'Konten published tidak ditemukan.',
        'revoked_cannot_rotate' => 'Platform API yang sudah dicabut tidak dapat merotasi Secret Key.',
        'expired_cannot_rotate' => 'Platform API yang kedaluwarsa tidak dapat merotasi Secret Key.',
    ],
];
