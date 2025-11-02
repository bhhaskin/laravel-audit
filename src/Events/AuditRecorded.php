<?php

declare(strict_types=1);

namespace LaravelAudit\Events;

use LaravelAudit\Models\Audit;

class AuditRecorded
{
    public function __construct(
        public readonly Audit $audit
    ) {
    }
}
