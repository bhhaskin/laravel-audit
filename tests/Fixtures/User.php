<?php

declare(strict_types=1);

namespace LaravelAudit\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use LaravelAudit\Traits\HasAuditUuid;

class User extends Authenticatable
{
    use HasAuditUuid;

    protected $guarded = [];
}
