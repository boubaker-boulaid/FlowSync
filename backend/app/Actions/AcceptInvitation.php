<?php

namespace App\Actions;

use App\Enums\AuditAction;
use App\Exceptions\InvalidState;
use App\Exceptions\InvitationExpired;
use App\Models\Invitation;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AuditLogger;
use App\Support\CurrentMember;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AcceptInvitation
{
    public function handle(string $token, User $user): Member
    {
        try {
            return DB::transaction(function () use ($token, $user) {
                // Lock the invitation so another request can't use it at the same time
                $invitation = Invitation::where('token_hash', hash('sha256', $token))->lockForUpdate()->firstOrFail();

                abort_if($invitation->revoked_at !== null, 404);
                abort_unless(Workspace::whereKey($invitation->workspace_id)->exists(), 404);

                // Check acceptance first: an accepted invitation can also be expired
                if ($invitation->accepted_at !== null) {
                    throw new InvalidState('accepted', ['pending']);
                }

                if ($invitation->expires_at->isPast()) {
                    throw new InvitationExpired;
                }

                if (Member::where('workspace_id', $invitation->workspace_id)->where('user_id', $user->id)->exists()) {
                    throw $this->alreadyMember();
                }

                $member = Member::create([
                    'workspace_id' => $invitation->workspace_id,
                    'user_id' => $user->id,
                    'role' => $invitation->role,
                ]);

                $invitation->update([
                    'accepted_at' => now(),
                    'accepted_user_id' => $user->id,
                ]);

                app()->instance(CurrentMember::class, new CurrentMember($member));

                AuditLogger::record(AuditAction::MemberJoined->value, 'member', $member->id, [
                    'email' => $invitation->email,
                    'role' => $invitation->role,
                ]);

                return $member;
            });
        } catch (UniqueConstraintViolationException) {
            // The same user accepted another invitation to this workspace after the member check
            throw $this->alreadyMember();
        }
    }

    private function alreadyMember(): InvalidState
    {
        return new InvalidState('pending', ['pending'], 'You are already a member of this workspace.');
    }
}
