<?php

declare(strict_types=1);

return [
    'secret_shown_once' => 'Copy this Secret Key into the consuming platform environment now. It cannot be viewed again.',
    'errors' => [
        'credentials_required' => 'Both Public Key and Secret Key are required.',
        'credentials_invalid' => 'The API credentials are invalid, expired, or revoked.',
        'scope_denied' => 'The API platform is not authorized for this content.',
        'rate_limited' => 'The API platform request limit has been reached.',
        'content_not_found' => 'Published content was not found.',
        'revoked_cannot_rotate' => 'A revoked API platform cannot rotate its Secret Key.',
        'expired_cannot_rotate' => 'An expired API platform cannot rotate its Secret Key.',
    ],
];
