<?php

use App\Http\Resources\InvitationResource;
use App\Models\Invitation;

/**
 * Summary of getInvitationResource
 *
 * @return array<string, mixed>
 */
function getInvitationResource(Invitation $invitation): array
{
    return (new InvitationResource($invitation))->toArray(app('request'));
}

/**
 * Summary of testInvitationResource
 *
 * @param  array<string, mixed>  $invitationResource
 */
function testInvitationResource(array $invitationResource, Invitation $invitation, string $status): void
{
    expect($invitationResource)->toBe([
        'id' => $invitation->id,
        'email' => $invitation->email,
        'role' => $invitation->role,
        'status' => $status,
        'invited_by' => [
            'id' => $invitation->inviter->id,
            'name' => $invitation->inviter->name,
        ],
        'expires_at' => $invitation->expires_at->copy()->utc()->format('Y-m-d\TH:i:s.v\Z'),
        'accepted_at' => $invitation->accepted_at?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z'),
        'revoked_at' => $invitation->revoked_at?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z'),
        'created_at' => $invitation->created_at->copy()->utc()->format('Y-m-d\TH:i:s.v\Z'),
    ]);
}

it('shows a pending invitation as pending', function () {
    $invitation = Invitation::factory()->create();

    testInvitationResource(getInvitationResource($invitation), $invitation, 'pending');
});

it('shows an invitation past its expiry as expired', function () {
    $invitation = Invitation::factory()->expired()->create();

    testInvitationResource(getInvitationResource($invitation), $invitation, 'expired');
});

it('shows an accepted invitation as accepted', function () {
    $invitation = Invitation::factory()->accepted()->create();

    testInvitationResource(getInvitationResource($invitation), $invitation, 'accepted');
});

it('shows an revoked invitation as revoked', function () {
    $invitation = Invitation::factory()->revoked()->create();

    testInvitationResource(getInvitationResource($invitation), $invitation, 'revoked');
});

it('prefers accepted over expired', function () {
    $invitation = Invitation::factory()->accepted()->expired()->create();

    testInvitationResource(getInvitationResource($invitation), $invitation, 'accepted');
});

it('prefers revoked over expired', function () {
    $invitation = Invitation::factory()->revoked()->expired()->create();

    testInvitationResource(getInvitationResource($invitation), $invitation, 'revoked');
});

it('never exposes the token or internal user ids', function () {
    $invitation = Invitation::factory()->create();

    testInvitationResource(getInvitationResource($invitation), $invitation, 'pending');

    expect(getInvitationResource($invitation))->not->toHaveKeys([
        'token', 'token_hash', 'accepted_user_id', 'invited_by_user_id',
    ]);
});
