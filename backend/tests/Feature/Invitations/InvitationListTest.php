<?php

use App\Models\Invitation;
use App\Models\Member;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

function listUrl(Member $member, string $query = ''): string
{
    return "api/v1/workspaces/{$member->workspace_id}/invitations{$query}";
}

it('lists pending invitations by default with the documented shape', function () {
    $admin = Member::factory()->admin()->create();
    $pending = Invitation::factory()->create(['workspace_id' => $admin->workspace_id, 'invited_by_user_id' => $admin->user_id]);
    Invitation::factory()->accepted()->create(['workspace_id' => $admin->workspace_id]);
    Invitation::factory()->revoked()->create(['workspace_id' => $admin->workspace_id]);
    Invitation::factory()->expired()->create(['workspace_id' => $admin->workspace_id]);

    actingAs($admin->user)->getJson(listUrl($admin))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $pending->id)
        ->assertJsonPath('data.0.status', 'pending')
        ->assertJsonPath('data.0.invited_by.id', $admin->user_id)
        ->assertJsonStructure([
            'data' => [['id', 'email', 'role', 'status', 'invited_by' => ['id', 'name'], 'expires_at', 'accepted_at', 'revoked_at', 'created_at']],
            'meta' => ['request_id', 'current_page', 'per_page', 'total', 'last_page'],
        ])
        ->assertJsonMissingPath('data.0.token_hash');
});

it('filters by each status', function (string $status, string $state) {
    $admin = Member::factory()->admin()->create();
    $match = Invitation::factory()->{$state}()->create(['workspace_id' => $admin->workspace_id]);
    Invitation::factory()->create(['workspace_id' => $admin->workspace_id]);

    $response = actingAs($admin->user)->getJson(listUrl($admin, "?filter[status]={$status}"))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $match->id)
        ->assertJsonPath('data.0.status', $status);
})->with([
    'accepted' => ['accepted', 'accepted'],
    'revoked' => ['revoked', 'revoked'],
    'expired' => ['expired', 'expired'],
]);

it('filters by several statuses at once', function () {
    $admin = Member::factory()->admin()->create();
    Invitation::factory()->create(['workspace_id' => $admin->workspace_id]);
    Invitation::factory()->accepted()->create(['workspace_id' => $admin->workspace_id]);
    Invitation::factory()->revoked()->create(['workspace_id' => $admin->workspace_id]);

    actingAs($admin->user)->getJson(listUrl($admin, '?filter[status]=pending,accepted'))
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('rejects unknown filters and unknown statuses', function (string $query, string $field) {
    $admin = Member::factory()->admin()->create();

    actingAs($admin->user)->getJson(listUrl($admin, $query))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor($field, 'error.details.fields');
})->with([
    'unknown filter' => ['?filter[colour]=x', 'filter.colour'],
    'unknown status' => ['?filter[status]=bogus', 'filter.status'],
]);

it('paginates the list', function () {
    $admin = Member::factory()->admin()->create();
    Invitation::factory()->count(3)->create(['workspace_id' => $admin->workspace_id]);

    actingAs($admin->user)->getJson(listUrl($admin, '?per_page=2'))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);
});

it('does not list invitations of another workspace', function () {
    $admin = Member::factory()->admin()->create();
    Invitation::factory()->create();

    actingAs($admin->user)->getJson(listUrl($admin))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('forbids builders, operators and viewers from listing', function (string $role) {
    $member = Member::factory()->{$role}()->create();

    actingAs($member->user)->getJson(listUrl($member))->assertForbidden();
})->with(['builder', 'operator', 'viewer']);

it('hides the workspace from non-members', function () {
    $outsider = Member::factory()->admin()->create();
    $other = Member::factory()->admin()->create();

    actingAs($outsider->user)->getJson(listUrl($other))->assertNotFound();
});

it('requires authentication to list', function () {
    $admin = Member::factory()->admin()->create();

    getJson(listUrl($admin))->assertUnauthorized();
});
