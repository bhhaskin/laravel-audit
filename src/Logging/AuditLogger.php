<?php

declare(strict_types=1);

namespace LaravelAudit\Logging;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use LaravelAudit\Events\AuditRecorded;
use LaravelAudit\Events\AuditRecording;
use LaravelAudit\Models\Audit;

class AuditLogger
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config
    ) {
    }

    public function record(Model $model, string $event, array $customMeta = []): void
    {
        if (!$this->config['enabled'] ?? false) {
            return;
        }

        if (!(bool) Arr::get($this->config, "events.{$event}", true)) {
            return;
        }

        $values = $this->resolveValues($model, $event);

        $payload = [
            'event' => $event,
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'auditable_uuid' => $this->resolveUuid($model),
            'old_values' => $values['old'],
            'new_values' => $values['new'],
            'meta' => $this->resolveMeta($customMeta),
            'ip_address' => $this->resolveIpAddress(),
            'user_agent' => $this->resolveUserAgent(),
        ];

        if ($user = $this->resolveUser()) {
            $payload['user_type'] = $user->getMorphClass();
            $payload['user_id'] = $user->getAuthIdentifier();
            $payload['user_uuid'] = $this->resolveUuid($user);
        }

        $recordingEvent = new AuditRecording($model, $event, $payload);

        Event::dispatch($recordingEvent);

        $audit = Audit::query()->create($recordingEvent->payload);

        Event::dispatch(new AuditRecorded($audit));
    }

    /**
     * @return array{old: array<string, mixed>|null, new: array<string, mixed>|null}
     */
    protected function resolveValues(Model $model, string $event): array
    {
        $attributesToIgnore = (array) Arr::get($this->config, 'ignore', []);

        $filter = static fn (?array $values): ?array => is_array($values)
            ? Arr::except($values, $attributesToIgnore)
            : $values;

        if ($event === 'created') {
            return [
                'old' => null,
                'new' => $filter($model->getAttributes()),
            ];
        }

        if ($event === 'deleted') {
            return [
                'old' => $filter($model->getOriginal()),
                'new' => null,
            ];
        }

        if ($event === 'restored') {
            return [
                'old' => $filter($model->getOriginal()),
                'new' => $filter($model->getAttributes()),
            ];
        }

        $old = [];
        $new = [];

        foreach ($model->getChanges() as $attribute => $value) {
            $old[$attribute] = $model->getOriginal($attribute);
            $new[$attribute] = $value;
        }

        return [
            'old' => $filter($old),
            'new' => $filter($new),
        ];
    }

    protected function resolveUserAgent(): ?string
    {
        if (!app()->bound('request')) {
            return null;
        }

        $request = app('request');

        return method_exists($request, 'userAgent') ? $request->userAgent() : null;
    }

    protected function resolveIpAddress(): ?string
    {
        if (!app()->bound('request')) {
            return null;
        }

        $request = app('request');

        return method_exists($request, 'ip') ? $request->ip() : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function resolveMeta(array $custom): ?array
    {
        $resolved = array_merge(
            (array) Arr::get($this->config, 'meta', []),
            $custom,
        );

        return $resolved === [] ? null : $resolved;
    }

    protected function resolveUser(): ?Authenticatable
    {
        $resolver = Arr::get($this->config, 'user_resolver');

        if (is_callable($resolver)) {
            $user = $resolver();

            return $user instanceof Authenticatable ? $user : null;
        }

        if (is_string($resolver) && class_exists($resolver)) {
            $instance = app($resolver);

            if (is_callable($instance)) {
                $user = $instance();

                return $user instanceof Authenticatable ? $user : null;
            }
        }

        if (function_exists('auth')) {
            $auth = auth();

            return $auth->check() ? $auth->user() : null;
        }

        return null;
    }

    /**
     * @param Model|Authenticatable $subject
     */
    protected function resolveUuid(object $subject): ?string
    {
        if (method_exists($subject, 'getAttribute')) {
            $uuid = $subject->getAttribute('uuid');

            if (is_string($uuid) && Str::isUuid($uuid)) {
                return $uuid;
            }
        }

        if (method_exists($subject, 'uuid') && is_callable([$subject, 'uuid'])) {
            $uuid = $subject->uuid();

            if (is_string($uuid) && Str::isUuid($uuid)) {
                return $uuid;
            }
        }

        return null;
    }
}
