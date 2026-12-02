<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;
use function Pest\Laravel\withHeader;

beforeEach(function () {
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
    // Sanctum only starts a session for a stateful Origin header.
    withHeader('Origin', 'http://localhost:8080');
});

/** @param array<string, mixed> $attributes */
function signedInUser(array $attributes = []): User
{
    $user = User::factory()->create($attributes + ['password' => 'testpassword']);

    postJson('api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'testpassword',
    ])->assertOk();

    return $user;
}

it('changes the password and answers 204 with no body', function () {
    $user = signedInUser();

    putJson('api/v1/auth/password', [
        'current_password' => 'testpassword',
        'password' => 'correct-horse-battery-9',
        'password_confirmation' => 'correct-horse-battery-9',
    ])->assertNoContent();

    expect(Hash::check('correct-horse-battery-9', $user->fresh()->password))->toBeTrue();
});

it('rewrites the stored hash so other sessions are logged out', function () {
    $user = signedInUser();
    $before = $user->password;

    putJson('api/v1/auth/password', [
        'current_password' => 'testpassword',
        'password' => 'correct-horse-battery-9',
        'password_confirmation' => 'correct-horse-battery-9',
    ])->assertNoContent();

    // Other sessions carry a hash of the old password; a new hash invalidates them.
    expect($user->fresh()->password)->not->toBe($before);
});

it('rejects a wrong current password', function () {
    $user = signedInUser();
    $before = $user->password;

    putJson('api/v1/auth/password', [
        'current_password' => 'wrong-password',
        'password' => 'correct-horse-battery-9',
        'password_confirmation' => 'correct-horse-battery-9',
    ])->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('current_password', 'error.details.fields')
        ->assertJsonStructure(['error', 'meta' => ['request_id']]);

    expect($user->fresh()->password)->toBe($before);
});

it('rejects a weak or unconfirmed new password', function (array $payload) {
    signedInUser();

    putJson('api/v1/auth/password', ['current_password' => 'testpassword'] + $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('password', 'error.details.fields');
})->with([
    'too short' => [['password' => 'short', 'password_confirmation' => 'short']],
    'not confirmed' => [['password' => 'correct-horse-battery-9', 'password_confirmation' => 'different-one-12345']],
]);

it('forbids demo users from changing their password', function () {
    // Demo users cannot log in by password, so authenticate directly.
    $demo = User::factory()->demo()->create(['password' => 'testpassword']);
    $before = $demo->password;

    actingAs($demo)
        ->putJson('api/v1/auth/password', [
            'current_password' => 'testpassword',
            'password' => 'correct-horse-battery-9',
            'password_confirmation' => 'correct-horse-battery-9',
        ])->assertForbidden()
        ->assertJsonStructure(['error' => ['code'], 'meta' => ['request_id']]);

    expect($demo->fresh()->password)->toBe($before);
});

it('requires authentication', function () {
    putJson('api/v1/auth/password', [])
        ->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');
});
