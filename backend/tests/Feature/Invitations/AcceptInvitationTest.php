<?php

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\postJson;

/**
 * @param  array<string, mixed>  $attributes
 */
function acceptableInvitation(string $token, array $attributes = []): Invitation
{
    return Invitation::factory()->create([
        'token_hash' => hash('sha256', $token),
        ...$attributes,
    ]);
}

function acceptUrl(string $token): string
{
    return "api/v1/invitations/{$token}/accept";
}

/**
 * @return TestResponse<Response>
 */
function acceptAs(User $user, string $token): TestResponse
{
    return actingAs($user)->postJson(acceptUrl($token));
}

it('adds the user to the workspace with the invited role', function () {
    $user = User::factory()->create();
    $token = Str::random(48);
    $invitation = acceptableInvitation($token, ['role' => Role::Builder]);

    $response = acceptAs($user, $token)->assertOk()
        ->assertJsonPath('data.workspace.id', $invitation->workspace_id)
        ->assertJsonPath('data.workspace.name', $invitation->workspace->name)
        ->assertJsonPath('data.workspace.role', Role::Builder->value);

    expect($response['meta'])->toHaveKey('request_id')
        ->and($invitation->fresh()->accepted_at)->not->toBeNull()
        ->and($invitation->fresh()->accepted_user_id)->toBe($user->id);

    assertDatabaseHas('workspace_user', [
        'workspace_id' => $invitation->workspace_id,
        'user_id' => $user->id,
        'role' => Role::Builder->value,
    ]);
});

it('records member.joined with the new member as actor', function () {
    $user = User::factory()->create();
    $token = Str::random(48);
    $invitation = acceptableInvitation($token);

    acceptAs($user, $token)->assertOk();

    $member = Member::where('workspace_id', $invitation->workspace_id)->where('user_id', $user->id)->firstOrFail();

    assertDatabaseHas('audit_events', [
        'workspace_id' => $invitation->workspace_id,
        'actor_user_id' => $user->id,
        'action' => 'member.joined',
        'subject_id' => $member->id,
    ]);

    $metadata = DB::table('audit_events')->where('subject_id', $member->id)->value('metadata');

    expect(json_decode((string) $metadata, true))->toEqual(['email' => $invitation->email, 'role' => Role::Viewer->value]) // MySQL JSON reorders keys
        ->and((string) $metadata)->not->toContain($token);
});

it('lets an account with a different email accept', function () {
    $user = User::factory()->create(['email' => 'other@acme.test']);
    $token = Str::random(48);
    $invitation = acceptableInvitation($token, ['email' => 'lee@acme.test']);

    acceptAs($user, $token)->assertOk();

    expect($invitation->fresh()->accepted_user_id)->toBe($user->id);
});

it('refuses a second accept', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $token = Str::random(48);
    acceptableInvitation($token);

    acceptAs($first, $token)->assertOk();

    acceptAs($second, $token)->assertStatus(409)
        ->assertJsonPath('error.code', 'invalid_state')
        ->assertJsonPath('error.details.status', 'accepted');

    expect(Member::where('user_id', $second->id)->exists())->toBeFalse();
});

it('refuses a user who is already a member', function () {
    $member = Member::factory()->create(['role' => Role::Viewer]);
    $token = Str::random(48);
    $invitation = acceptableInvitation($token, [
        'workspace_id' => $member->workspace_id,
        'role' => Role::Admin,
    ]);

    acceptAs($member->user, $token)->assertStatus(409)
        ->assertJsonPath('error.code', 'invalid_state')
        ->assertJsonPath('error.details.status', 'pending');

    expect($member->fresh()->role)->toBe(Role::Viewer)
        ->and($invitation->fresh()->accepted_at)->toBeNull();
});

it('refuses a membership created by a concurrent accept', function () {
    $user = User::factory()->create();
    $token = Str::random(48);
    $invitation = acceptableInvitation($token);

    // Insert the same membership just before the action does, after its member check has passed.
    Member::creating(function (Member $member) {
        DB::table('workspace_user')->insert([
            'id' => (string) Str::ulid(),
            'workspace_id' => $member->workspace_id,
            'user_id' => $member->user_id,
            'role' => Role::Viewer->value,
        ]);
    });

    acceptAs($user, $token)->assertStatus(409)
        ->assertJsonPath('error.code', 'invalid_state');

    expect($invitation->fresh()->accepted_at)->toBeNull();
    assertDatabaseCount('audit_events', 0);
});

it('reports an accepted invitation even after it has expired', function () {
    $token = Str::random(48);
    Invitation::factory()->accepted()->expired()->create([
        'token_hash' => hash('sha256', $token),
    ]);

    acceptAs(User::factory()->create(), $token)->assertStatus(409)
        ->assertJsonPath('error.code', 'invalid_state')
        ->assertJsonPath('error.details.status', 'accepted');
});

it('rejects an expired invitation', function () {
    $user = User::factory()->create();
    $token = Str::random(48);
    Invitation::factory()->expired()->create([
        'token_hash' => hash('sha256', $token),
    ]);

    acceptAs($user, $token)->assertStatus(410)
        ->assertJsonPath('error.code', 'invitation_expired');

    expect(Member::where('user_id', $user->id)->exists())->toBeFalse();
});

it('returns not found for an unknown token', function () {
    acceptAs(User::factory()->create(), Str::random(48))->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');

    assertDatabaseCount('workspace_user', 0);
});

it('hides a revoked invitation from accept', function () {
    $user = User::factory()->create();
    $token = Str::random(48);
    Invitation::factory()->revoked()->create([
        'token_hash' => hash('sha256', $token),
    ]);

    acceptAs($user, $token)->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');

    assertDatabaseCount('workspace_user', 0);
});

it('hides a deleted workspace from accept', function () {
    $user = User::factory()->create();
    $token = Str::random(48);
    $invitation = acceptableInvitation($token);

    Workspace::whereKey($invitation->workspace_id)->delete();

    acceptAs($user, $token)->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');

    assertDatabaseCount('workspace_user', 0);
});

it('requires authentication to accept', function () {
    $token = Str::random(48);
    acceptableInvitation($token);

    postJson(acceptUrl($token))->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');

    assertDatabaseCount('workspace_user', 0);
});

it('requires a verified email to accept', function () {
    $token = Str::random(48);
    acceptableInvitation($token);

    acceptAs(User::factory()->unverified()->create(), $token)->assertForbidden()
        ->assertJsonPath('error.code', 'email_not_verified');

    assertDatabaseCount('workspace_user', 0);
});
