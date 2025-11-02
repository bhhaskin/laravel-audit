<?php

declare(strict_types=1);

namespace LaravelAudit\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use LaravelAudit\Logging\AuditLogger;
use LaravelAudit\Models\Audit;
use function class_uses_recursive;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(static function (Model $model): void {
            static::dispatchAudit($model, 'created');
        });

        static::updated(static function (Model $model): void {
            if (static::isRestoringAudit($model)) {
                return;
            }

            static::dispatchAudit($model, 'updated');
        });

        static::deleted(static function (Model $model): void {
            static::dispatchAudit($model, 'deleted');
        });

        if (static::usesSoftDeletes()) {
            static::restoring(static function (Model $model): void {
                static::markRestoringAudit($model);
            });

            static::restored(static function (Model $model): void {
                static::dispatchAudit($model, 'restored');
                static::unmarkRestoringAudit($model);
            });
        }
    }

    protected static function dispatchAudit(Model $model, string $event): void
    {
        /** @var AuditLogger $logger */
        $logger = app(AuditLogger::class);

        $logger->record($model, $event);
    }

    public function audits(): MorphMany
    {
        return $this->morphMany(Audit::class, 'auditable')->latest();
    }

    protected static function usesSoftDeletes(): bool
    {
        return in_array('Illuminate\\Database\\Eloquent\\SoftDeletes', class_uses_recursive(static::class), true);
    }

    protected static function isRestoringAudit(Model $model): bool
    {
        return isset(static::$restoringAudits[spl_object_id($model)]);
    }

    protected static function markRestoringAudit(Model $model): void
    {
        static::$restoringAudits[spl_object_id($model)] = true;
    }

    protected static function unmarkRestoringAudit(Model $model): void
    {
        unset(static::$restoringAudits[spl_object_id($model)]);
    }

    /**
     * @var array<int, bool>
     */
    protected static array $restoringAudits = [];
}
