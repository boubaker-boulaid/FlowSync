<?php

use App\Actions\Fortify\CreateNewUser;
use App\Enums\Role;
use App\Exceptions\RegistrationDisabled;
use App\Http\Middleware\EnsureRegistrationEnabled;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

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

    // Call the middleware directly because this test does not go through an HTTP route.
    expect(fn () => app(EnsureRegistrationEnabled::class)->handle(
        Request::create('/api/v1/auth/register', 'POST'),
        fn () => new Response,
    ))->toThrow(RegistrationDisabled::class);
});
