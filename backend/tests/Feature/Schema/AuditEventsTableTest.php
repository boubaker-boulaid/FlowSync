<?php

use App\Enums\AuditAction;
use App\Exceptions\InvalidState;
use App\Models\AuditEvent;
use App\Models\Workspace;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('rejects an update at the database level', function (): void {
    $event = AuditEvent::factory()->create(['action' => AuditAction::MemberRemoved]);

    // Query builder skips the model hook, so only the trigger can stop this.
    expect(fn () => DB::table('audit_events')->where('id', $event->id)->update(['action' => 'x']))
        ->toThrow(QueryException::class, 'audit_events rows are append-only');
});

it('rejects an update through the model before reaching the database', function (): void {
    // Pinned: the factory picks a random type, and an unchanged value never fires the hook.
    $event = AuditEvent::factory()->create(['subject_type' => 'member']);

    expect(fn () => $event->update(['subject_type' => 'workflow']))
        ->toThrow(InvalidState::class);
});

it('keeps the row untouched after a rejected update', function (): void {
    $event = AuditEvent::factory()->create(['subject_type' => 'member']);

    try {
        DB::table('audit_events')->where('id', $event->id)->update(['subject_type' => 'workflow']);
    } catch (QueryException) {
        // Expected: the trigger refuses the write.
    }

    expect($event->fresh()->subject_type)->toBe('member');
});

it('allows an audit event for a subject that no longer exists', function (): void {
    // subject_id has no foreign key, so history survives deleted subjects.
    $event = AuditEvent::factory()->create(['subject_id' => (string) Str::ulid()]);

    expect($event->exists)->toBeTrue();
});

it('refuses an audit event for an unknown workspace', function (): void {
    expect(fn () => AuditEvent::factory()->create(['workspace_id' => (string) Str::ulid()]))
        ->toThrow(QueryException::class);
});

it('refuses to delete a workspace that has audit events', function (): void {
    $event = AuditEvent::factory()->create();

    expect(fn () => Workspace::query()->whereKey($event->workspace_id)->forceDelete())
        ->toThrow(QueryException::class);
});

it('stores metadata as an array and created_at with milliseconds', function (): void {
    $event = AuditEvent::factory()->create(['metadata' => ['from' => 'builder', 'to' => 'admin']]);

    expect($event->fresh()->metadata)->toEqual(['from' => 'builder', 'to' => 'admin']) // MySQL JSON reorders keys
        ->and(DB::table('audit_events')->where('id', $event->id)->value('created_at'))
        ->toMatch('/\.\d{3}$/');
});
