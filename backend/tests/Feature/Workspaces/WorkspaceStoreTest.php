<?php

use App\Enums\Role;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

it('creates a workspace owned by the caller', function () {
    $user = User::factory()->create();

    $response = actingAs($user)->postJson('api/v1/workspaces', ['name' => 'Globex Support'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Globex Support')
        ->assertJsonPath('data.role', 'owner')
        ->assertJsonStructure(['data' => ['id', 'name', 'role', 'demo_expires_at', 'deleted_at', 'created_at'], 'meta' => ['request_id']]);

    $member = Member::where('user_id', $user->id)->sole();

    expect($member->workspace_id)->toBe($response->json('data.id'))
        ->and($member->role)->toBe(Role::Owner);
});

it('refuses an unverified user and creates nothing', function () {
    actingAs(User::factory()->unverified()->create())->postJson('api/v1/workspaces', ['name' => 'Globex'])
        ->assertForbidden()
        ->assertJsonPath('error.code', 'email_not_verified');

    expect(Workspace::count())->toBe(0);
});

it('refuses a demo user and creates nothing', function () {
    actingAs(User::factory()->demo()->create())->postJson('api/v1/workspaces', ['name' => 'Globex'])
        ->assertForbidden()
        ->assertJsonPath('error.code', 'forbidden');

    expect(Workspace::count())->toBe(0);
});

it('rejects a missing or too long name', function (array $payload) {
    actingAs(User::factory()->create())->postJson('api/v1/workspaces', $payload)
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('name', 'error.details.fields');

    expect(Workspace::count())->toBe(0);
})->with([
    'missing' => [[]],
    'too long' => [['name' => str_repeat('a', 101)]],
]);

it('requires authentication to create a workspace', function () {
    postJson('api/v1/workspaces', ['name' => 'Globex'])
        ->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');
});
