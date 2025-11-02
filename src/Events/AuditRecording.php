<?php

declare(strict_types=1);

namespace LaravelAudit\Events;

use Illuminate\Database\Eloquent\Model;

class AuditRecording
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly Model $model,
        public readonly string $event,
        public array $payload
    ) {
    }
}
