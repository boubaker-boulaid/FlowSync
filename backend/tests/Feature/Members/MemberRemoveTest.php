<?php

use App\Models\AuditEvent;
use App\Models\Member;
use App\Models\User;

use function Pest\Laravel\actingAs;

it('lets an admin remove a member and records it in the audit log', function () {
    $admin = Member::factory()->admin()->create();
    $targetMember = Member::factory()->viewer()->create([
        'workspace_id' => $admin->workspace_id,
    ]);

    actingAs($admin->user)->deleteJson("api/v1/workspaces/{$admin->workspace_id}/members/{$targetMember->id}")
        ->assertNoContent();

    $auditEvent = AuditEvent::where('actor_user_id', $admin->user_id)->first();
    $metadata = $auditEvent->metadata;

    expect(Member::whereKey($targetMember->id)->count())->toBe(0)
        ->and(User::whereKey($targetMember->user_id)->count())->toBe(1);

    expect($auditEvent->actor_user_id)->toBe($admin->user_id)
        ->and($auditEvent->subject_type)->toBe('member')
        ->and($auditEvent->subject_id)->toBe($targetMember->id)
        ->and($metadata['user_id'])->toBe($targetMember->user_id)
        ->and($metadata['user_name'])->toBe($targetMember->user->name)
        ->and($metadata['role'])->toBe('viewer')
        ->and($metadata['self'])->toBe(false);
});

it('lets a member leave the workspace', function () {
    $member = Member::factory()->operator()->create();

    actingAs($member->user)->deleteJson("api/v1/workspaces/{$member->workspace_id}/members/{$member->id}")
        ->assertNoContent();

    $auditEvent = AuditEvent::where('actor_user_id', $member->user_id)->first();
    $metadata = $auditEvent->metadata;

    expect(Member::whereKey($member->id)->count())->toBe(0)
        ->and(User::whereKey($member->user_id)->count())->toBe(1);

    expect($auditEvent->actor_user_id)->toBe($member->user_id)
        ->and($auditEvent->subject_type)->toBe('member')
        ->and($auditEvent->subject_id)->toBe($member->id)
        ->and($metadata['user_id'])->toBe($member->user_id)
        ->and($metadata['user_name'])->toBe($member->user->name)
        ->and($metadata['role'])->toBe('operator')
        ->and($metadata['self'])->toBe(true);
});

it('forbids a viewer from removing another member', function () {
    $viewer = Member::factory()->viewer()->create();
    $targetMember = Member::factory()->builder()->create([
        'workspace_id' => $viewer->workspace_id,
    ]);

    actingAs($viewer->user)->deleteJson("api/v1/workspaces/{$viewer->workspace_id}/members/{$targetMember->id}")
        ->assertForbidden();

    expect(Member::whereKey($targetMember->id)->count())->toBe(1)
        ->and(AuditEvent::where('actor_user_id', $viewer->user_id)->count())->toBe(0);
});

it('refuses to let the owner leave', function () {
    $owner = Member::factory()->owner()->create();

    actingAs($owner->user)->deleteJson("api/v1/workspaces/{$owner->workspace_id}/members/{$owner->id}")
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'invalid_state')
        ->assertJsonPath('error.message', 'The owner cannot leave the workspace. Transfer ownership first.');

    expect(Member::whereKey($owner->id)->count())->toBe(1)
        ->and(AuditEvent::where('actor_user_id', $owner->user_id)->count())->toBe(0);
});

it('refuses to let an admin remove the owner', function () {
    $admin = Member::factory()->admin()->create();
    $owner = Member::factory()->owner()->create([
        'workspace_id' => $admin->workspace_id,
    ]);

    actingAs($admin->user)->deleteJson("api/v1/workspaces/{$admin->workspace_id}/members/{$owner->id}")
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'invalid_state')
        ->assertJsonPath('error.message', 'The owner cannot be removed. Transfer ownership first.');

    expect(Member::whereKey($owner->id)->count())->toBe(1)
        ->and(AuditEvent::where('actor_user_id', $admin->user_id)->count())->toBe(0);
});

it('hides members of another workspace when removing', function () {
    $adminOfWorkspace1 = Member::factory()->admin()->create();
    $memberOfWorkspace2 = Member::factory()->builder()->create();

    actingAs($adminOfWorkspace1->user)->deleteJson("api/v1/workspaces/{$adminOfWorkspace1->workspace_id}/members/{$memberOfWorkspace2->id}")
        ->assertNotFound();

    expect(Member::whereKey($memberOfWorkspace2->id)->count())->toBe(1)
        ->and(AuditEvent::where('actor_user_id', $adminOfWorkspace1->user_id)->count())->toBe(0);
});
