<?php

use App\Enums\Role;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\Member;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\postJson;

beforeEach(function () {
    Mail::fake();
});

/**
 * @return TestResponse<Response>
 */
function invite(Member $inviter, string $email, string $role): TestResponse
{
    return actingAs($inviter->user)->postJson("api/v1/workspaces/{$inviter->workspace_id}/invitations", [
        'email' => $email,
        'role' => $role,
    ]);
}

// The raw token only exists inside the queued mail, so tests read it from there.
function queuedToken(): string
{
    return Mail::queued(InvitationMail::class)->last()->token;
}

function openInvitation(string $workspaceId, string $email): Invitation
{
    return Invitation::where('workspace_id', $workspaceId)->where('pending_email', Str::lower($email))->firstOrFail();
}

function testToken(string $token, Invitation $invitation): void
{
    expect($invitation->token_hash)->toBe(hash('sha256', $token))
        ->and(json_encode($invitation))->not->toContain($token);
}

it('creates a pending invitation and queues the mail', function () {
    $admin = Member::factory()->admin()->create();
    $email = 'testemail@gmail.com';

    invite($admin, $email, Role::Operator->value)->assertCreated();

    assertDatabaseHas('workspace_invitations', [
        'workspace_id' => $admin->workspace_id,
        'email' => $email,
        'pending_email' => $email,
        'role' => Role::Operator->value,
        'invited_by_user_id' => $admin->user_id,
    ]);

    // Only demo Workspaces use the log mailer; everyone else must get a real email.
    Mail::assertQueued(InvitationMail::class, fn (InvitationMail $mail) => $mail->hasTo($email) && $mail->mailer !== 'log');
});

it('stores only the hash of the token', function () {
    $admin = Member::factory()->admin()->create();
    $email = 'testemail@gmail.com';

    invite($admin, $email, Role::Operator->value)->assertCreated();

    testToken(queuedToken(), openInvitation($admin->workspace_id, $email));
});

it('lowercases the email', function () {
    $admin = Member::factory()->admin()->create();
    $email = 'TESTMAIL@gmail.com';

    invite($admin, $email, Role::Operator->value)->assertCreated();

    $invitation = openInvitation($admin->workspace_id, $email);

    testToken(queuedToken(), $invitation);
    expect($invitation->email)->toBe(Str::lower($email));
});

it('revokes the old invitation when the same email is invited again', function () {
    $admin = Member::factory()->admin()->create();
    $email = 'testemail@gmail.com';

    invite($admin, $email, Role::Operator->value)->assertCreated();
    $oldToken = Mail::queued(InvitationMail::class)->first()->token;

    invite($admin, $email, Role::Operator->value)->assertCreated();

    $old = Invitation::where('token_hash', hash('sha256', $oldToken))->firstOrFail();
    $new = openInvitation($admin->workspace_id, $email);

    // the old link is dead, the new one is the only open invitation
    expect($old->revoked_at)->not->toBeNull()
        ->and($old->pending_email)->toBeNull()
        ->and($new->id)->not->toBe($old->id);

    testToken(queuedToken(), $new);

    assertDatabaseCount('workspace_invitations', 2);
    Mail::assertQueuedCount(2);
});

it('rejects an email that already belongs to a member', function () {
    $admin = Member::factory()->admin()->create();
    $member = Member::factory()->create(['workspace_id' => $admin->workspace_id]);

    invite($admin, $member->user->email, Role::Viewer->value)
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('email', 'error.details.fields');

    assertDatabaseCount('workspace_invitations', 0);
    Mail::assertNothingQueued();
});

it('allows inviting a member of another workspace', function () {
    $admin = Member::factory()->admin()->create();
    $elsewhere = Member::factory()->create();

    invite($admin, $elsewhere->user->email, Role::Viewer->value)->assertCreated();
});

it('rejects the owner role and unknown roles', function (string $role) {
    $admin = Member::factory()->admin()->create();

    invite($admin, 'testemail@gmail.com', $role)
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('role', 'error.details.fields');

    assertDatabaseCount('workspace_invitations', 0);
    Mail::assertNothingQueued();
})->with(['owner', 'god']);

it('requires a valid email', function (string $email) {
    $admin = Member::factory()->admin()->create();

    invite($admin, $email, Role::Viewer->value)
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('email', 'error.details.fields');
})->with(['', 'not-an-email']);

it('forbids builders, operators and viewers', function (string $role) {
    $workspaceMember = Member::factory()->create(['role' => $role]);

    invite($workspaceMember, 'testemail@gmail.com', Role::Viewer->value)->assertForbidden();

    assertDatabaseCount('workspace_invitations', 0);
    Mail::assertNothingQueued();
})->with(['builder', 'operator', 'viewer']);

it('hides the workspace from non-members', function () {
    $workspace = Member::factory()->admin()->create();
    $outsider = Member::factory()->admin()->create();

    actingAs($outsider->user)
        ->postJson("api/v1/workspaces/{$workspace->workspace_id}/invitations", [
            'email' => 'testemail@gmail.com',
            'role' => Role::Viewer->value,
        ])
        ->assertNotFound();

    assertDatabaseCount('workspace_invitations', 0);
});

it('requires authentication', function () {
    $workspace = Member::factory()->admin()->create();

    postJson("api/v1/workspaces/{$workspace->workspace_id}/invitations", [
        'email' => 'testemail@gmail.com',
        'role' => Role::Viewer->value,
    ])->assertUnauthorized();
});

it('records member.invited in the audit log without the token', function () {
    $admin = Member::factory()->admin()->create();
    $email = 'testemail@gmail.com';

    invite($admin, $email, Role::Operator->value)->assertCreated();

    $invitation = openInvitation($admin->workspace_id, $email);

    assertDatabaseHas('audit_events', [
        'workspace_id' => $admin->workspace_id,
        'actor_user_id' => $admin->user_id,
        'action' => 'member.invited',
        'subject_id' => $invitation->id,
    ]);

    $metadata = DB::table('audit_events')->where('subject_id', $invitation->id)->value('metadata');

    expect(json_decode((string) $metadata, true))->toEqual(['email' => $email, 'role' => Role::Operator->value]) // MySQL JSON reorders keys
        ->and((string) $metadata)->not->toContain(queuedToken());
});

it('returns the invitation without its token on invite', function () {
    $admin = Member::factory()->admin()->create();
    $email = 'testemail@gmail.com';

    $response = invite($admin, $email, Role::Operator->value)->assertCreated()
        ->assertJsonStructure([
            'data' => [
                'id',
                'email',
                'role',
                'status',
                'invited_by' => ['id', 'name'],
                'expires_at',
                'accepted_at',
                'revoked_at',
                'created_at',
            ],
            'meta' => [
                'request_id',
            ],
        ])->assertJsonPath('data.status', 'pending');

    expect($response['data'])->not->toHaveKeys([
        'token', 'token_hash', 'accepted_user_id', 'invited_by_user_id',
    ]);

});

it('sends a demo workspace invitation to the log mailer', function () {
    $workspace = Workspace::factory()->create([
        'demo_expires_at' => now()->addDay(),
    ]);
    $admin = Member::factory()->admin()->create([
        'workspace_id' => $workspace->id,
    ]);
    $email = 'testmail@gmail.com';

    invite($admin, $email, Role::Builder->value)->assertCreated();

    Mail::assertQueued(InvitationMail::class, fn (InvitationMail $mail) => $mail->mailer === 'log');
});
