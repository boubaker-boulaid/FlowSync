<?php

use App\Models\Member;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

it('shows the workspace to any member with their own role', function (string $role) {
    $member = Member::factory()->{$role}()->create();

    actingAs($member->user)->getJson("api/v1/workspaces/{$member->workspace_id}")
        ->assertOk()
        ->assertJsonPath('data.id', $member->workspace_id)
        ->assertJsonPath('data.name', $member->workspace->name)
        ->assertJsonPath('data.role', $role)
        ->assertJsonStructure(['data' => ['id', 'name', 'role', 'demo_expires_at', 'deleted_at', 'created_at'], 'meta' => ['request_id']]);
})->with(['owner', 'admin', 'builder', 'operator', 'viewer']);

it('returns 404 to a user who is not a member', function () {
    $member = Member::factory()->create();

    actingAs(User::factory()->create())->getJson("api/v1/workspaces/{$member->workspace_id}")
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found')
        ->assertJsonStructure(['meta' => ['request_id']]);
});

it('returns 404 for a soft deleted workspace', function () {
    $member = Member::factory()->owner()->create();
    $member->workspace->delete();

    actingAs($member->user)->getJson("api/v1/workspaces/{$member->workspace_id}")
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
});

it('returns 404 for an id that does not exist', function () {
    actingAs(User::factory()->create())->getJson('api/v1/workspaces/01JD0NOSUCHWORKSPACE00000')
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
});

it('refuses an unverified member with email_not_verified', function () {
    $member = Member::factory()->for(User::factory()->unverified())->create();

    actingAs($member->user)->getJson("api/v1/workspaces/{$member->workspace_id}")
        ->assertForbidden()
        ->assertJsonPath('error.code', 'email_not_verified');
});

it('requires authentication to show a workspace', function () {
    $member = Member::factory()->create();

    getJson("api/v1/workspaces/{$member->workspace_id}")
        ->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');
});
