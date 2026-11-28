<?php

use App\Actions\CreateWorkspace;
use App\Enums\Role;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;

it('creates a workspace with one owner member', function () {
    $user = User::factory()->create();

    $workspace = app(CreateWorkspace::class)->handle($user, 'test workspace');

    expect(Workspace::count())->toBe(1)
        ->and(Member::where('role', Role::Owner)->count())->toBe(1)
        ->and($workspace->name)->toBe('test workspace');
});
