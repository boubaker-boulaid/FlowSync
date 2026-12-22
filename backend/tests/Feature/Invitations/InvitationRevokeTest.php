<?php

use App\Models\AuditEvent;
use App\Models\Invitation;
use App\Models\Member;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\deleteJson;

function revokeUrl(Member $member, Invitation $invitation): string
{
    return "api/v1/workspaces/{$member->workspace_id}/invitations/{$invitation->id}";
}

it('lets an admin revoke a pending invitation and records it', function () {
    $admin = Member::factory()->admin()->create();
    $invitation = Invitation::factory()->create(['workspace_id' => $admin->workspace_id]);

    actingAs($admin->user)->deleteJson(revokeUrl($admin, $invitation))->assertNoContent();

    $audit = AuditEvent::where('actor_user_id', $admin->user_id)->firstOrFail();

    expect($invitation->fresh()->revoked_at)->not->toBeNull()
        ->and($audit->subject_id)->toBe($invitation->id)
        ->and($audit->metadata['email'])->toBe($invitation->email);
});

it('lets an admin revoke an expired invitation', function () {
    $admin = Member::factory()->admin()->create();
    $invitation = Invitation::factory()->expired()->create(['workspace_id' => $admin->workspace_id]);

    actingAs($admin->user)->deleteJson(revokeUrl($admin, $invitation))->assertNoContent();

    expect($invitation->fresh()->revoked_at)->not->toBeNull();
});

it('refuses to revoke an accepted or revoked invitation', function (string $state) {
    $admin = Member::factory()->admin()->create();
    $invitation = Invitation::factory()->{$state}()->create(['workspace_id' => $admin->workspace_id]);

    actingAs($admin->user)->deleteJson(revokeUrl($admin, $invitation))
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'invalid_state');

    expect(AuditEvent::count())->toBe(0);
})->with(['accepted', 'revoked']);

it('hides invitations of another workspace', function () {
    $admin = Member::factory()->admin()->create();
    $foreign = Invitation::factory()->create();

    actingAs($admin->user)->deleteJson(revokeUrl($admin, $foreign))->assertNotFound();

    expect($foreign->fresh()->revoked_at)->toBeNull();
});

it('forbids builders, operators and viewers from revoking', function (string $role) {
    $member = Member::factory()->{$role}()->create();
    $invitation = Invitation::factory()->create(['workspace_id' => $member->workspace_id]);

    actingAs($member->user)->deleteJson(revokeUrl($member, $invitation))->assertForbidden();

    expect($invitation->fresh()->revoked_at)->toBeNull();
})->with(['builder', 'operator', 'viewer']);

it('requires authentication to revoke', function () {
    $admin = Member::factory()->admin()->create();
    $invitation = Invitation::factory()->create(['workspace_id' => $admin->workspace_id]);

    deleteJson(revokeUrl($admin, $invitation))->assertUnauthorized();
});
