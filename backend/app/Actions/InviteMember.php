<?php

namespace App\Actions;

use App\Enums\AuditAction;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InviteMember
{
    public function handle(Workspace $workspace, User $user, string $email, string $role): Invitation
    {
        return DB::transaction(function () use ($email, $role, $user, $workspace) {
            $email = Str::lower($email);
            $token = Str::random(48);

            $memberExists = Member::whereHas('user', fn ($q) => $q->where('email', $email))->where('workspace_id', $workspace->id)->exists();

            if ($memberExists) {
                throw ValidationException::withMessages([
                    'email' => 'Already a member in this workspace.',
                ]);
            }

            // check if an invitation with the same email is stell open and revoke it
            Invitation::where('workspace_id', $workspace->id)->where('pending_email', $email)->update([
                'revoked_at' => now(),
            ]);

            $invitation = Invitation::create([
                'workspace_id' => $workspace->id,
                'email' => $email,
                'role' => $role,
                'token_hash' => hash('sha256', $token),
                'invited_by_user_id' => $user->id,
                'expires_at' => now()->addDays(7),
            ]);

            AuditLogger::record(AuditAction::MemberInvited->value, 'member', $invitation->id, [
                'email' => $email,
                'role' => $role,
            ]);

            DB::afterCommit(function () use ($email, $invitation, $token, $workspace) {
                if ($workspace->demo_expires_at !== null) {
                    // Demo invitations are only logged, so the public demo can't be used to send spam
                    Mail::mailer('log')->to($email)->queue(new InvitationMail($invitation, $token));
                } else {
                    Mail::to($email)->queue(new InvitationMail($invitation, $token));
                }
            });

            return $invitation;
        });
    }
}
