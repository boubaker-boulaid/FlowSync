<?php

use App\Models\Member;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patchJson;

it('lets an owner or admin rename the workspace', function (string $role) {
    $member = Member::factory()->{$role}()->create();

    actingAs($member->user)->patchJson("api/v1/workspaces/{$member->workspace_id}", ['name' => 'Acme Store EU'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Acme Store EU')
        ->assertJsonPath('data.role', $role)
        ->assertJsonStructure(['meta' => ['request_id']]);

    expect($member->workspace->fresh()->name)->toBe('Acme Store EU');
})->with(['owner', 'admin']);

it('forbids roles below admin from renaming', function (string $role) {
    $member = Member::factory()->{$role}()->create();
    $originalName = $member->workspace->name;

    actingAs($member->user)->patchJson("api/v1/workspaces/{$member->workspace_id}", ['name' => 'Renamed'])
        ->assertForbidden()
        ->assertJsonPath('error.code', 'forbidden');

    expect($member->workspace->fresh()->name)->toBe($originalName);
})->with(['builder', 'operator', 'viewer']);

it('returns 404 to a non-member and leaves the workspace unchanged', function () {
    $member = Member::factory()->owner()->create();
    $originalName = $member->workspace->name;

    actingAs(User::factory()->create())->patchJson("api/v1/workspaces/{$member->workspace_id}", ['name' => 'Hijacked'])
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');

    expect($member->workspace->fresh()->name)->toBe($originalName);
});

it('rejects a missing or too long name', function (array $payload) {
    $member = Member::factory()->admin()->create();
    $originalName = $member->workspace->name;

    actingAs($member->user)->patchJson("api/v1/workspaces/{$member->workspace_id}", $payload)
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('name', 'error.details.fields');

    expect($member->workspace->fresh()->name)->toBe($originalName);
})->with([
    'missing' => [[]],
    'too long' => [['name' => str_repeat('a', 101)]],
]);

it('ignores fields outside the rename contract', function () {
    $member = Member::factory()->owner()->create();

    actingAs($member->user)->patchJson("api/v1/workspaces/{$member->workspace_id}", [
        'name' => 'Renamed',
        'demo_expires_at' => now()->addDay()->toIso8601String(),
        'deleted_at' => now()->toIso8601String(),
    ])->assertOk()
        ->assertJsonPath('data.deleted_at', null)
        ->assertJsonPath('data.demo_expires_at', null);

    $fresh = $member->workspace->fresh();

    expect($fresh->demo_expires_at)->toBeNull()
        ->and($fresh->deleted_at)->toBeNull();
});

it('requires authentication to rename a workspace', function () {
    $member = Member::factory()->create();

    patchJson("api/v1/workspaces/{$member->workspace_id}", ['name' => 'Anonymous'])
        ->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');
});
