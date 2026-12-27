<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class PublicPagePublishStateChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /** @param list<int> $pageIds */
    public function __construct(
        public readonly array $pageIds,
        public readonly bool $isPublished,
        public readonly ?int $actorId = null,
    ) {}
}
