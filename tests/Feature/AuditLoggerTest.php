<?php

declare(strict_types=1);

namespace LaravelAudit\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use LaravelAudit\Events\AuditRecorded;
use LaravelAudit\Events\AuditRecording;
use LaravelAudit\Models\Audit;
use LaravelAudit\Tests\Fixtures\Post;
use LaravelAudit\Tests\Fixtures\User;

it('records audits with uuids for auditable models and users', function (): void {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'user@example.com',
        'password' => 'secret',
    ]);

    $this->actingAs($user);

    Event::fake([
        AuditRecording::class,
        AuditRecorded::class,
    ]);

    $post = Post::create([
        'title' => 'Draft Post',
        'body' => 'Initial body',
    ]);

    $post->update(['title' => 'Published Post']);
    $post->delete();
    $post->restore();
    $post->refresh();

    expect(Audit::count())->toBe(4);

    $events = Audit::orderBy('id')->pluck('event')->all();

    expect($events)->toBe([
        'created',
        'updated',
        'deleted',
        'restored',
    ]);

    $createdAudit = Audit::event('created')->first();
    $restoredAudit = Audit::event('restored')->first();

    expect($createdAudit)->not->toBeNull()
        ->and(Str::isUuid($createdAudit->uuid))->toBeTrue()
        ->and($createdAudit->auditable_uuid)->toEqual($post->uuid)
        ->and($createdAudit->user_uuid)->toEqual($user->uuid);

    expect($restoredAudit)->not->toBeNull()
        ->and($restoredAudit->old_values)->not->toBeNull()
        ->and($restoredAudit->new_values)->not->toBeNull();

    Event::assertDispatchedTimes(AuditRecording::class, 4);
    Event::assertDispatchedTimes(AuditRecorded::class, 4);

    Event::assertDispatched(AuditRecorded::class, function (AuditRecorded $event) use ($post): bool {
        return $event->audit->auditable_uuid === $post->uuid
            && $event->audit->event === 'restored';
    });

    Event::assertDispatched(AuditRecording::class, function (AuditRecording $event) use ($post): bool {
        return $event->event === 'deleted'
            && $event->payload['auditable_id'] === $post->getKey();
    });
});

it('respects disabled audit events via configuration', function (): void {
    config()->set('audit.events.updated', false);

    $user = User::create([
        'name' => 'Config User',
        'email' => 'config@example.com',
        'password' => 'secret',
    ]);

    $this->actingAs($user);

    $post = Post::create([
        'title' => 'Config Post',
    ]);

    $post->update(['title' => 'Config Post Updated']);

    expect(Audit::event('updated')->exists())->toBeFalse()
        ->and(Audit::count())->toBe(1);
});
