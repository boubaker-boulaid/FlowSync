<?php

use App\Enums\Role;
use App\Models\Invitation;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

it('rejects a second open invitation for the same email and workspace', function (): void {
    $invitation = Invitation::factory()->create();

    expect(fn () => Invitation::factory()->create([
        'workspace_id' => $invitation->workspace_id,
        'email' => $invitation->email,
    ]))->toThrow(UniqueConstraintViolationException::class, 'uq_invitations_pending');
});

it('allows a new invitation once the old one is closed', function (string $state): void {
    $closed = Invitation::factory()->{$state}()->create();

    $open = Invitation::factory()->create([
        'workspace_id' => $closed->workspace_id,
        'email' => $closed->email,
    ]);

    expect($open->exists)->toBeTrue();
})->with(['accepted', 'revoked']);

it('rejects the owner role at the database level', function (): void {
    expect(fn () => Invitation::factory()->create(['role' => Role::Owner]))
        ->toThrow(QueryException::class, 'ck_invitations_role');
});

it('rejects an invitation that is both accepted and revoked', function (): void {
    expect(fn () => Invitation::factory()->accepted()->revoked()->create())
        ->toThrow(QueryException::class, 'ck_invitations_not_both');
});
