<?php

use App\Models\User;

use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withHeader;

beforeEach(function () {
    // Sanctum only starts a session for a stateful Origin header.
    withHeader('Origin', 'http://localhost:8080');
});

it('renames the current user and returns the updated profile', function () {
    $user = User::factory()->create([
        'name' => 'Old Name',
        'email' => 'profile@gmail.com',
        'password' => 'testpassword',
    ]);

    postJson('api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'testpassword',
    ])->assertStatus(200);

    patchJson('api/v1/auth/me', [
        'name' => 'New Name',
    ])->assertStatus(200)
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.name', 'New Name')
        ->assertJsonPath('data.email', $user->email)
        ->assertExactJsonStructure([
            'data' => [
                'id',
                'name',
                'email',
                'email_verified_at',
                'is_demo',
                'created_at',
            ],
            'meta' => [
                'request_id',
            ],
        ]);

    expect($user->fresh()->name)->toBe('New Name');
});

it('ignores fields outside the profile update contract', function () {
    $user = User::factory()->create([
        'name' => 'Original Name',
        'email' => 'original@gmail.com',
        'password' => 'testpassword',
        'email_verified_at' => '2026-01-01 12:00:00',
        'is_demo' => false,
    ]);
    $originalPassword = $user->password;

    postJson('api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'testpassword',
    ])->assertStatus(200);

    patchJson('api/v1/auth/me', [
        'name' => 'Renamed User',
        'email' => 'intruder@gmail.com',
        'password' => 'replacedpassword',
        'is_demo' => true,
        'email_verified_at' => null,
    ])->assertStatus(200)
        ->assertJsonPath('data.name', 'Renamed User')
        ->assertJsonPath('data.email', 'original@gmail.com')
        ->assertJsonPath('data.is_demo', false)
        ->assertJsonPath('data.email_verified_at', '2026-01-01T12:00:00.000000Z');

    $fresh = $user->fresh();

    expect($fresh->email)->toBe('original@gmail.com')
        ->and($fresh->password)->toBe($originalPassword)
        ->and($fresh->is_demo)->toBeFalse()
        ->and($fresh->email_verified_at->toDateTimeString())->toBe('2026-01-01 12:00:00');
});

it('rejects a missing or too long name', function (array $payload) {
    $user = User::factory()->create([
        'name' => 'Unchanged Name',
        'email' => 'validation@gmail.com',
        'password' => 'testpassword',
    ]);

    postJson('api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'testpassword',
    ])->assertStatus(200);

    patchJson('api/v1/auth/me', $payload)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('name', 'error.details.fields');

    expect($user->fresh()->name)->toBe('Unchanged Name');
})->with([
    'missing' => [[]],
    'too long' => [['name' => str_repeat('a', 101)]],
]);

it('requires authentication to update the profile', function () {
    patchJson('api/v1/auth/me', [
        'name' => 'Anonymous',
    ])->assertStatus(401)
        ->assertJsonPath('error.code', 'unauthenticated');
});
