<?php

use App\Enums\AuditAction;
use App\Enums\Role;
use App\Models\AuditEvent;
use App\Models\Member;

use function Pest\Laravel\actingAs;

it('lets an admin change a member role and records it in the audit log', function () {
    $admin = Member::factory()->admin()->create();
    $targetMember = Member::factory()->viewer()->create([
        'workspace_id' => $admin->workspace_id,
    ]);

    actingAs($admin->user)->patchJson("api/v1/workspaces/{$admin->workspace_id}/members/{$targetMember->id}", [
        'role' => 'builder',
    ])->assertOk();

    expect($targetMember->fresh()->role)->toBe(Role::Builder);

    $auditEvent = AuditEvent::where('actor_user_id', $admin->user_id)->first();
    $metadata = $auditEvent->metadata;

    expect($auditEvent->action)->toBe(AuditAction::MemberRoleChanged)
        ->and($auditEvent->subject_type)->toBe('member')
        ->and($auditEvent->subject_id)->toBe($targetMember->id);

    expect($metadata['user_id'])->toBe($targetMember->user_id)
        ->and($metadata['from'])->toBe('viewer')
        ->and($metadata['to'])->toBe('builder');
});

it('refuses to change the owner role', function () {
    $admin = Member::factory()->admin()->create();
    $owner = Member::factory()->owner()->create([
        'workspace_id' => $admin->workspace_id,
    ]);

    actingAs($admin->user)->patchJson("api/v1/workspaces/{$admin->workspace_id}/members/{$owner->id}", [
        'role' => 'builder',
    ])->assertStatus(409)
        ->assertJsonPath('error.code', 'invalid_state')
        ->assertJsonPath('error.message', 'The owner cannot be re-roled. Transfer ownership first.');

    expect($owner->fresh()->role)->toBe(Role::Owner);
});

it('refuses to assign the owner role', function () {
    $admin = Member::factory()->admin()->create();
    $targetMember = Member::factory()->viewer()->create([
        'workspace_id' => $admin->workspace_id,
    ]);

    actingAs($admin->user)->patchJson("api/v1/workspaces/{$admin->workspace_id}/members/{$targetMember->id}", [
        'role' => 'owner',
    ])->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('role', 'error.details.fields');

    expect($targetMember->fresh()->role)->toBe(Role::Viewer);
});

it('forbids a builder from changing roles', function () {
    $builder = Member::factory()->builder()->create();
    $targetMember = Member::factory()->viewer()->create([
        'workspace_id' => $builder->workspace_id,
    ]);

    actingAs($builder->user)->patchJson("api/v1/workspaces/{$builder->workspace_id}/members/{$targetMember->id}", [
        'role' => 'operator',
    ])->assertStatus(403)
        ->assertJsonPath('error.code', 'forbidden');

    expect($targetMember->fresh()->role)->toBe(Role::Viewer);
});

it('hides members of another workspace', function () {
    $adminOfWorkspace1 = Member::factory()->admin()->create();
    $memberOfWorkspace2 = Member::factory()->operator()->create();

    actingAs($adminOfWorkspace1->user)->patchJson("api/v1/workspaces/{$adminOfWorkspace1->workspace_id}/members/{$memberOfWorkspace2->id}", [
        'role' => 'builder',
    ])->assertStatus(404)
        ->assertJsonPath('error.code', 'not_found');

    expect($memberOfWorkspace2->fresh()->role)->toBe(Role::Operator);
});
