<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

use function Pest\Laravel\postJson;
use function Pest\Laravel\travel;

beforeEach(function () {
    // Password validation calls the Pwned Passwords API; fake it to keep tests offline.
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
    // Reset links are sent as notifications; Mail::fake() also guards against any direct mailable.
    Mail::fake();
    Notification::fake();
});

it('returns the same 200 body for a known and an unknown email', function () {
    User::factory()->create(['email' => 'known@acme.test']);

    $known = postJson('api/v1/auth/forgot-password', ['email' => 'known@acme.test'])
        ->assertOk()
        ->assertJsonPath('data.message', 'If that email exists, a reset link has been sent.')
        ->assertJsonStructure(['data' => ['message'], 'meta' => ['request_id']]);

    $unknown = postJson('api/v1/auth/forgot-password', ['email' => 'nobody@acme.test'])
        ->assertOk()
        ->assertJsonStructure(['data' => ['message'], 'meta' => ['request_id']]);

    // Only the request id may differ; anything else would reveal whether the account exists.
    expect($unknown->json('data'))->toBe($known->json('data'));
});

it('sends a reset notification only to a known user', function () {
    $user = User::factory()->create(['email' => 'known@acme.test']);

    postJson('api/v1/auth/forgot-password', ['email' => 'nobody@acme.test'])->assertOk();
    Notification::assertNothingSent();

    postJson('api/v1/auth/forgot-password', ['email' => 'known@acme.test'])->assertOk();
    Notification::assertSentTo($user, ResetPassword::class);
});

it('resets the password with a valid token', function () {
    $user = User::factory()->create(['email' => 'reset@acme.test']);
    $token = Password::createToken($user);

    postJson('api/v1/auth/reset-password', [
        'token' => $token,
        'email' => 'reset@acme.test',
        'password' => 'correct-horse-battery-9',
        'password_confirmation' => 'correct-horse-battery-9',
    ])->assertOk()
        ->assertJsonStructure(['data' => ['message'], 'meta' => ['request_id']]);

    expect(Hash::check('correct-horse-battery-9', $user->fresh()->password))->toBeTrue();
});

it('rejects a wrong token with a field error on email', function () {
    $user = User::factory()->create(['email' => 'reset@acme.test']);
    $oldHash = $user->password;

    postJson('api/v1/auth/reset-password', [
        'token' => 'not-the-real-token',
        'email' => 'reset@acme.test',
        'password' => 'correct-horse-battery-9',
        'password_confirmation' => 'correct-horse-battery-9',
    ])->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('email', 'error.details.fields')
        ->assertJsonStructure(['error', 'meta' => ['request_id']]);

    expect($user->fresh()->password)->toBe($oldHash);
});

it('rejects an expired token with a field error on email', function () {
    $user = User::factory()->create(['email' => 'reset@acme.test']);
    $token = Password::createToken($user);

    // Reset tokens live 60 minutes.
    travel(61)->minutes();

    postJson('api/v1/auth/reset-password', [
        'token' => $token,
        'email' => 'reset@acme.test',
        'password' => 'correct-horse-battery-9',
        'password_confirmation' => 'correct-horse-battery-9',
    ])->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonValidationErrorFor('email', 'error.details.fields');
});

it('rejects a reused token', function () {
    $user = User::factory()->create(['email' => 'reset@acme.test']);
    $token = Password::createToken($user);
    $payload = [
        'token' => $token,
        'email' => 'reset@acme.test',
        'password' => 'correct-horse-battery-9',
        'password_confirmation' => 'correct-horse-battery-9',
    ];

    postJson('api/v1/auth/reset-password', $payload)->assertOk();

    // The token row is deleted after a successful reset.
    postJson('api/v1/auth/reset-password', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('email', 'error.details.fields');
});

it('rate limits forgot-password to three requests per minute', function () {
    foreach (range(1, 3) as $_) {
        postJson('api/v1/auth/forgot-password', ['email' => 'known@acme.test'])->assertOk();
    }

    postJson('api/v1/auth/forgot-password', ['email' => 'known@acme.test'])
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonStructure(['error' => ['code'], 'meta' => ['request_id']]);
});
