<?php

namespace App\Actions;

use App\Enums\AuditAction;
use App\Enums\Role;
use App\Exceptions\InvalidState;
use App\Models\Member;
use App\Models\Workspace;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class TransferOwnership
{
    public function handle(Workspace $workspace, Member $currentOwner, Member $target): void
    {
        DB::transaction(function () use ($workspace, $currentOwner, $target) {
            $ids = [$currentOwner->id, $target->id];
            // re-read both rows and lock them in a fixed order to prevent deadlocks
            $lockedRows = Member::whereIn('id', $ids)->lockForUpdate()->orderBy('id')->get();

            $currentOwner = $lockedRows->where('id', $currentOwner->id)->firstOrFail();
            $target = $lockedRows->where('id', $target->id)->firstOrFail();

            // check the owner role again it might of been demoted from another request
            if ($currentOwner->role !== Role::Owner) {
                throw new InvalidState('owner', ['admin', 'builder', 'operator', 'viewer'], 'The owner has already been demoted to admin.');
            }

            // check the role again the target member could of been promoted from another request
            if ($target->role === Role::Owner) {
                throw new InvalidState('owner', ['admin', 'builder', 'operator', 'viewer'], 'The member has already been promoted to owner.');
            }

            // demote the owner first because the workspace cannot have two owners at once
            $currentOwner->update([
                'role' => Role::Admin,
            ]);

            // promote the target to owner
            $target->update([
                'role' => Role::Owner,
            ]);

            // log the action
            AuditLogger::record(AuditAction::WorkspaceOwnershipTransferred->value, 'workspace', $workspace->id, [
                'from_user_id' => $currentOwner->user_id,
                'to_user_id' => $target->user_id,
            ]);
        });
    }
}
