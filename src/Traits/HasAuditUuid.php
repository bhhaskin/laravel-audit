<?php

declare(strict_types=1);

namespace LaravelAudit\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasAuditUuid
{
    public static function bootHasAuditUuid(): void
    {
        static::creating(static function (Model $model): void {
            if (!$model->getAttribute('uuid')) {
                $model->setAttribute('uuid', (string) Str::uuid());
            }
        });
    }
}
