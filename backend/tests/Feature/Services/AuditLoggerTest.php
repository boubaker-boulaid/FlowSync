<?php

use App\Models\Member;
use App\Services\AuditLogger;
use App\Support\CurrentMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function auditAs(Member $member): void
{
    app()->instance(CurrentMember::class, new CurrentMember($member));
}

it('records the actor and workspace from the current member', function () {
    $member = Member::factory()->create();
    auditAs($member);
    $subjectId = (string) Str::ulid();
    $metadata = [
        'from' => 'viewer',
        'to' => 'builder',
    ];

    AuditLogger::record('member.role_changed', 'member', $subjectId, $metadata);

    $row = DB::table('audit_events')->sole();

    // MySQL's JSON type reorders object keys, so compare structure, not order.
    expect($row->workspace_id)->toBe($member->workspace_id)
        ->and($row->actor_user_id)->toBe($member->user_id)
        ->and($row->action)->toBe('member.role_changed')
        ->and($row->subject_type)->toBe('member')
        ->and($row->subject_id)->toBe($subjectId)
        ->and(json_decode($row->metadata, true))->toEqual($metadata);
});

it('rejects an unknown action before writing a row', function () {
    $member = Member::factory()->create();
    auditAs($member);

    expect(fn () => AuditLogger::record('member.invalidaction', 'member', (string) Str::ulid()))
        ->toThrow(ValueError::class);

    expect(DB::table('audit_events')->count())->toBe(0);
});

it('ignores workspace and actor values passed in metadata', function () {
    $member = Member::factory()->create();
    auditAs($member);

    AuditLogger::record('credential.created', 'credential', (string) Str::ulid(), [
        'workspace_id' => (string) Str::ulid(),
        'actor_user_id' => (string) Str::ulid(),
    ]);

    $row = DB::table('audit_events')->sole();

    expect($row->workspace_id)->toBe($member->workspace_id)
        ->and($row->actor_user_id)->toBe($member->user_id);
});

it('keeps nested metadata unchanged', function () {
    $member = Member::factory()->create();
    auditAs($member);

    AuditLogger::record('workflow.published', 'workflow', (string) Str::ulid(), [
        'headers' => ['authorization' => 'Bearer secret'],
    ]);

    $row = DB::table('audit_events')->sole();

    expect(json_decode($row->metadata, true))->toEqual([
        'headers' => ['authorization' => 'Bearer secret'],
    ]);
});
