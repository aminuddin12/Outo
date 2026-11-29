<?php

namespace App\Exceptions;

use RuntimeException;

class SecurityBlockedException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $reason,
        public readonly int $statusCode = 403,
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message, $statusCode);
    }
}
