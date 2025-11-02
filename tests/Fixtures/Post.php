<?php

declare(strict_types=1);

namespace LaravelAudit\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use LaravelAudit\Traits\Auditable;
use LaravelAudit\Traits\HasAuditUuid;

class Post extends Model
{
    use Auditable;
    use HasAuditUuid;
    use SoftDeletes;

    protected $table = 'posts';

    protected $guarded = [];
}
