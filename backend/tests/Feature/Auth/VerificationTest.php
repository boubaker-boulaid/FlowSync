<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;
use function Pest\Laravel\travel;

beforeEach(function () {
    Mail::fake();
    Notification::fake();
});

function verificationUrl(User $user, ?string $hash = null): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->getKey(),
        'hash' => $hash ?? sha1($user->getEmailForVerification()),
    ]);
}

it('verifies the email through a valid signed link and redirects to the app', function () {
    $user = User::factory()->unverified()->create();

    actingAs($user)
        ->get(verificationUrl($user))
        ->assertRedirect('/app?verified=1')
        ->assertStatus(302);

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

it('rejects a tampered link with 403', function () {
    $user = User::factory()->unverified()->create();

    // The hash is part of the signed path; changing it breaks the signature.
    actingAs($user)
        ->getJson(verificationUrl($user, sha1('someone-else@acme.test')).'x')
        ->assertForbidden();

    expect($user->fresh()->email_verified_at)->toBeNull();
});

it('rejects an expired link with 403', function () {
    $user = User::factory()->unverified()->create();
    $url = verificationUrl($user);

    travel(61)->minutes();

    actingAs($user)->getJson($url)->assertForbidden();

    expect($user->fresh()->email_verified_at)->toBeNull();
});

it('requires authentication to verify', function () {
    $user = User::factory()->unverified()->create();

    getJson(verificationUrl($user))
        ->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');
});

it('resends the verification email with 202', function () {
    $user = User::factory()->unverified()->create();

    actingAs($user)
        ->postJson('api/v1/auth/email/verification-notification')
        ->assertStatus(202)
        ->assertJsonStructure(['data' => ['message'], 'meta' => ['request_id']]);

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('answers 204 and sends nothing when the email is already verified', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    actingAs($user)
        ->postJson('api/v1/auth/email/verification-notification')
        ->assertNoContent();

    Notification::assertNothingSent();
});

it('rate limits the resend to three requests per minute', function () {
    $user = User::factory()->unverified()->create();

    foreach (range(1, 3) as $_) {
        actingAs($user)->postJson('api/v1/auth/email/verification-notification')->assertStatus(202);
    }

    actingAs($user)
        ->postJson('api/v1/auth/email/verification-notification')
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonStructure(['error' => ['code'], 'meta' => ['request_id']]);
});
