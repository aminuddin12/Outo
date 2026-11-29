<?php

namespace App\Exceptions;

use RuntimeException;

class PublicPageNotFoundException extends RuntimeException
{
    public function __construct(public readonly string $slug)
    {
        parent::__construct(sprintf('Public page [%s] was not found.', $slug), 404);
    }
}
