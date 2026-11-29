<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PublicSettingsUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $group,
        public readonly ?int $updatedByUserId,
        public readonly array $changes = [],
    ) {}
}
