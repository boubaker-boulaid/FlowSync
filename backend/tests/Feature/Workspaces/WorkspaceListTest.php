<?php

use App\Models\Member;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

it('lists only the caller\'s workspaces, each with the correct role', function () {
    $owned = Member::factory()->owner()->create();
    $built = Member::factory()->builder()->create(['user_id' => $owned->user_id]);
    $viewed = Member::factory()->viewer()->create(['user_id' => $owned->user_id]);

    // A stranger's workspace must never show up
    Member::factory()->create();

    $response = actingAs($owned->user)->getJson('api/v1/workspaces')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure(['data', 'meta' => ['request_id']]);

    // Compare id => role so the check does not depend on list order
    /** @var list<array{id: string, role: string}> $items */
    $items = $response->json('data');
    $roles = array_column($items, 'role', 'id');

    expect($roles)->toEqual([
        $owned->workspace_id => 'owner',
        $built->workspace_id => 'builder',
        $viewed->workspace_id => 'viewer',
    ]);
});

it('exposes exactly the documented workspace fields', function () {
    $member = Member::factory()->owner()->create();

    actingAs($member->user)->getJson('api/v1/workspaces')
        ->assertOk()
        ->assertJsonPath('data.0.id', $member->workspace_id)
        ->assertJsonStructure(['data' => [['id', 'name', 'role', 'demo_expires_at', 'deleted_at', 'created_at']]])
        // Milliseconds and a Z suffix, as every other timestamp in the API
        ->assertJsonPath('data.0.created_at', $member->workspace->created_at->utc()->format('Y-m-d\TH:i:s.v\Z'));
});

it('hides soft deleted workspaces from the list', function () {
    $member = Member::factory()->owner()->create();
    $member->workspace->delete();

    actingAs($member->user)->getJson('api/v1/workspaces')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('requires authentication to list workspaces', function () {
    getJson('api/v1/workspaces')
        ->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');
});
