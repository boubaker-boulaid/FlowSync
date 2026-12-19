<?php

use App\Actions\TransferOwnership;
use App\Enums\AuditAction;
use App\Enums\Role;
use App\Exceptions\InvalidState;
use App\Models\AuditEvent;
use App\Models\Member;

use function Pest\Laravel\actingAs;

it('lets the owner transfer ownership to another member', function () {
    $owner = Member::factory()->owner()->create();
    $target = Member::factory()->admin()->create([
        'workspace_id' => $owner->workspace_id,
    ]);

    actingAs($owner->user)->postJson("api/v1/workspaces/{$owner->workspace_id}/transfer-ownership", [
        'member_id' => $target->id,
    ])->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $target->id, 'role' => 'owner'])
        ->assertJsonStructure(['data', 'meta' => ['request_id']]);

    expect($owner->fresh()->role)->toBe(Role::Admin)
        ->and($target->fresh()->role)->toBe(Role::Owner)
        ->and(Member::where('role', Role::Owner)->count())->toBe(1);
});

it('records the ownership transfer in the audit log', function () {
    $owner = Member::factory()->owner()->create();
    $target = Member::factory()->admin()->create([
        'workspace_id' => $owner->workspace_id,
    ]);

    actingAs($owner->user)->postJson("api/v1/workspaces/{$owner->workspace_id}/transfer-ownership", [
        'member_id' => $target->id,
    ])->assertOk();

    $auditEvent = AuditEvent::where('actor_user_id', $owner->user_id)
        ->where('action', AuditAction::WorkspaceOwnershipTransferred)->firstOrFail();
    $metadata = $auditEvent->metadata;

    expect($auditEvent->subject_type)->toBe('workspace')
        ->and($auditEvent->subject_id)->toBe($owner->workspace_id)
        ->and($metadata['from_user_id'])->toBe($owner->user_id)
        ->and($metadata['to_user_id'])->toBe($target->user_id);
});

it('forbids an admin from transferring ownership', function () {
    $admin = Member::factory()->admin()->create();
    $target = Member::factory()->operator()->create([
        'workspace_id' => $admin->workspace_id,
    ]);

    actingAs($admin->user)->postJson("api/v1/workspaces/{$admin->workspace_id}/transfer-ownership", [
        'member_iddd' => $target->id,
    ])->assertForbidden()
        ->assertJsonPath('error.code', 'forbidden');

    expect($admin->fresh()->role)->toBe(Role::Admin)
        ->and($target->fresh()->role)->toBe(Role::Operator)
        ->and(AuditEvent::where('actor_user_id', $admin->user_id)->count())->toBe(0);
});

it('refuses to transfer ownership to yourself', function () {
    $owner = Member::factory()->owner()->create();

    actingAs($owner->user)->postJson("api/v1/workspaces/{$owner->workspace_id}/transfer-ownership", [
        'member_id' => $owner->id,
    ])->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('member_id', 'error.details.fields');

    expect($owner->fresh()->role)->toBe(Role::Owner)
        ->and(AuditEvent::where('actor_user_id', $owner->user_id)->count())->toBe(0);
});

it('refuses a member of another workspace', function () {
    $owner = Member::factory()->owner()->create();
    $target = Member::factory()->admin()->create();

    actingAs($owner->user)->postJson("api/v1/workspaces/{$owner->workspace_id}/transfer-ownership", [
        'member_id' => $target->id,
    ])->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('member_id', 'error.details.fields');

    expect($owner->fresh()->role)->toBe(Role::Owner)
        ->and($target->fresh()->role)->toBe(Role::Admin)
        ->and(AuditEvent::where('actor_user_id', $owner->user_id)->count())->toBe(0);
});

it('requires a member id', function () {
    $owner = Member::factory()->owner()->create();
    $target = Member::factory()->admin()->create([
        'workspace_id' => $owner->workspace_id,
    ]);

    actingAs($owner->user)->postJson("api/v1/workspaces/{$owner->workspace_id}/transfer-ownership")
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('member_id', 'error.details.fields');

    expect($owner->fresh()->role)->toBe(Role::Owner)
        ->and($target->fresh()->role)->toBe(Role::Admin)
        ->and(AuditEvent::where('actor_user_id', $owner->user_id)->count())->toBe(0);
});
it('forbids an admin before validating the body', function () {
    $admin = Member::factory()->admin()->create();

    actingAs($admin->user)->postJson("api/v1/workspaces/{$admin->workspace_id}/transfer-ownership")
        ->assertForbidden();
});

it('refuses a transfer when the current owner was already demoted', function () {
    $owner = Member::factory()->owner()->create();
    $target = Member::factory()->admin()->create(['workspace_id' => $owner->workspace_id]);

    // Simulates another request that demoted the owner after this one loaded it
    $owner->update(['role' => Role::Admin]);

    expect(fn () => app(TransferOwnership::class)->handle($owner->workspace, $owner, $target))
        ->toThrow(InvalidState::class);

    expect($target->fresh()->role)->toBe(Role::Admin)
        ->and(AuditEvent::count())->toBe(0);
});
