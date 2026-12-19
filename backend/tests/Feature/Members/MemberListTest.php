<?php

use App\Models\Member;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

function createWorkspaceMember(Member $workspaceMember, string $name, string $email, string $role = 'viewer'): Member
{
    return Member::factory()->{$role}()->create([
        'workspace_id' => $workspaceMember->workspace_id,
        'user_id' => User::factory()->create(['name' => $name, 'email' => $email])->id,
    ]);
}

it('lists the workspace members with the documented shape', function () {
    $owner = Member::factory()->owner()->create([
        'user_id' => User::factory()->create(['name' => 'Zoe Owner', 'email' => 'zoe@acme.test'])->id,
    ]);
    createWorkspaceMember($owner, 'Ana Patel', 'ana@acme.test', 'builder');
    createWorkspaceMember($owner, 'Ben Osei', 'ben@acme.test');

    actingAs($owner->user)->getJson("api/v1/workspaces/{$owner->workspace_id}/members")
        ->assertOk()
        ->assertJsonCount(3, 'data')
        // Default sort is the user's name, ascending
        ->assertJsonPath('data.0.user.name', 'Ana Patel')
        ->assertJsonPath('data.2.user.name', 'Zoe Owner')
        ->assertJsonStructure([
            'data' => [['id', 'role', 'created_at', 'updated_at', 'user' => ['id', 'name', 'email']]],
            'meta' => ['request_id', 'current_page', 'per_page', 'total', 'last_page'],
        ])
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 25)
        ->assertJsonPath('meta.total', 3);
});

it('filters by one or more roles', function () {
    $owner = Member::factory()->owner()->create();
    createWorkspaceMember($owner, 'Ana Patel', 'ana@acme.test', 'builder');
    createWorkspaceMember($owner, 'Ben Osei', 'ben@acme.test');

    $response = actingAs($owner->user)
        ->getJson("api/v1/workspaces/{$owner->workspace_id}/members?filter[role]=owner,viewer")
        ->assertOk()
        ->assertJsonCount(2, 'data');

    /** @var list<array{role: string}> $items */
    $items = $response->json('data');

    expect(array_column($items, 'role'))->toEqualCanonicalizing(['owner', 'viewer']);
});

it('searches by a name or email prefix', function () {
    $owner = Member::factory()->owner()->create([
        'user_id' => User::factory()->create(['name' => 'Zoe Owner', 'email' => 'zoe@acme.test'])->id,
    ]);
    createWorkspaceMember($owner, 'Ana Patel', 'ana@acme.test', 'builder');
    createWorkspaceMember($owner, 'Ben Osei', 'ben@acme.test');

    actingAs($owner->user)
        ->getJson("api/v1/workspaces/{$owner->workspace_id}/members?filter[search]=ana")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.user.email', 'ana@acme.test');

    actingAs($owner->user)
        ->getJson("api/v1/workspaces/{$owner->workspace_id}/members?filter[search]=ben@acme")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.user.name', 'Ben Osei');
});

it('rejects an unknown filter instead of ignoring it', function () {
    $owner = Member::factory()->owner()->create();

    $response = actingAs($owner->user)
        ->getJson("api/v1/workspaces/{$owner->workspace_id}/members?filter[colour]=red")
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed');

    /** @var array<string, list<string>> $fields */
    $fields = $response->json('error.details.fields');

    expect(array_keys($fields))->toContain('filter.colour');
});

it('paginates and bounds per_page', function () {
    $owner = Member::factory()->owner()->create();
    createWorkspaceMember($owner, 'Ana Patel', 'ana@acme.test', 'builder');
    createWorkspaceMember($owner, 'Ben Osei', 'ben@acme.test');

    actingAs($owner->user)
        ->getJson("api/v1/workspaces/{$owner->workspace_id}/members?per_page=2&page=2")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.total', 3);

    actingAs($owner->user)
        ->getJson("api/v1/workspaces/{$owner->workspace_id}/members?per_page=500")
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed');
});

it('only lists members of the addressed workspace', function () {
    $owner = Member::factory()->owner()->create();
    Member::factory()->create();

    actingAs($owner->user)
        ->getJson("api/v1/workspaces/{$owner->workspace_id}/members")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.user.id', $owner->user_id);

    actingAs(User::factory()->create())
        ->getJson("api/v1/workspaces/{$owner->workspace_id}/members")
        ->assertNotFound();
});

it('requires authentication to list members', function () {
    $owner = Member::factory()->owner()->create();

    getJson("api/v1/workspaces/{$owner->workspace_id}/members")
        ->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');
});
