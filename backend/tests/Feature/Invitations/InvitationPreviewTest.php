<?php

use App\Models\Invitation;
use App\Models\Workspace;
use Illuminate\Support\Str;

use function Pest\Laravel\getJson;

function createInvitation(string $token): Invitation
{
    return Invitation::factory()->create([
        'token_hash' => hash('sha256', $token),
    ]);
}

function token(): string
{
    return Str::random(48);
}

it('shows a pending invitation to a guest', function () {
    $token = token();
    $invitation = createInvitation($token);

    $response = getJson("api/v1/invitations/{$token}")->assertOk()
        ->assertJsonPath('data.workspace_name', $invitation->workspace->name)
        ->assertJsonPath('data.role', $invitation->role)
        ->assertJsonPath('data.email', $invitation->email)
        ->assertJsonPath('data.invited_by_name', $invitation->inviter->name);

    expect($response['data'])->not->toHaveKeys([
        'token', 'token_hash', 'accepted_user_id', 'invited_by_user_id',
    ])->and($response['meta'])->toHaveKey('request_id');
});

it('returns not found for an unknown token', function () {
    $unknownToken = token();

    getJson("api/v1/invitations/{$unknownToken}")->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
});

it('hides a revoked invitation', function () {
    $token = token();
    Invitation::factory()->revoked()->create([
        'token_hash' => hash('sha256', $token),
    ]);

    getJson("api/v1/invitations/{$token}")->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
});

it('hides an invitation to a deleted workspace', function () {
    $token = token();
    $invitation = createInvitation($token);

    Workspace::whereKey($invitation->workspace_id)->delete();

    getJson("api/v1/invitations/{$token}")->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
});

it('reports an accepted invitation even after it has expired', function () {
    $token = token();
    Invitation::factory()->accepted()->expired()->create([
        'token_hash' => hash('sha256', $token),
    ]);

    getJson("api/v1/invitations/{$token}")->assertStatus(409)
        ->assertJsonPath('error.code', 'invalid_state')
        ->assertJsonPath('error.details.status', 'accepted')
        ->assertJsonPath('error.details.allowed_from.0', 'pending');
});

it('rejects an expired invitation', function () {
    $token = token();
    Invitation::factory()->expired()->create([
        'token_hash' => hash('sha256', $token),
    ]);

    getJson("api/v1/invitations/{$token}")->assertStatus(410)
        ->assertJsonPath('error.code', 'invitation_expired');
});
