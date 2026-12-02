<?php

use App\Actions\Fortify\CreateNewUser;
use App\Enums\Role;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

use function Pest\Laravel\postJson;

beforeEach(function () {
    // Password validation calls the Pwned Passwords API; fake it to keep tests offline and deterministic.
    Http::fake([
        'api.pwnedpasswords.com/*' => Http::response(''),
    ]);
});

it('creates the user, workspace and owner membership together', function () {
    $user = app(CreateNewUser::class)->create([
        'name' => 'Sam Rivera',
        'email' => 'Sam@Acme.test',
        'password' => 'correct-horse-battery-9',
        'password_confirmation' => 'correct-horse-battery-9',
    ]);

    expect($user->email)->toBe('sam@acme.test')
        ->and($user->is_demo)->toBeFalse()
        ->and(User::count())->toBe(1)
        ->and(Workspace::count())->toBe(1)
        ->and(Workspace::firstOrFail()->name)->toBe("Sam Rivera's workspace")
        ->and(Member::where('role', Role::Owner)->count())->toBe(1);
});

it('rejects a weak password', function () {
    app(CreateNewUser::class)->create([
        'name' => 'Sam Rivera',
        'email' => 'sam@acme.test',
        'password' => 'short',
        'password_confirmation' => 'short',
    ]);
})->throws(ValidationException::class);

it('rejects an email already taken with different casing', function () {
    User::factory()->create(['email' => 'taken@acme.test']);

    app(CreateNewUser::class)->create([
        'name' => 'Sam Rivera',
        'email' => 'TAKEN@ACME.test',
        'password' => 'correct-horse-battery-9',
        'password_confirmation' => 'correct-horse-battery-9',
    ]);
})->throws(ValidationException::class);

it('blocks registration before validation when signups are disabled', function () {
    config()->set('flowsync.registration_enabled', false);

    postJson('api/v1/auth/register', [
        'name' => 'Sam Rivera',
        'email' => 'sam@acme.test',
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertForbidden()
        ->assertJsonPath('error.code', 'registration_disabled');

    expect(User::count())->toBe(0);
});

it('rate limits registration to three requests per minute per email', function () {
    // The limiter runs before validation, so invalid requests still count toward the limit.
    foreach (range(1, 3) as $_) {
        postJson('api/v1/auth/register', ['email' => 'same@acme.test'])
            ->assertUnprocessable();
    }

    postJson('api/v1/auth/register', ['email' => 'same@acme.test'])
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonStructure(['error' => ['code'], 'meta' => ['request_id']]);

    // The bucket key includes the email, so another email from the same IP is not throttled.
    postJson('api/v1/auth/register', ['email' => 'other@acme.test'])
        ->assertUnprocessable();
});
