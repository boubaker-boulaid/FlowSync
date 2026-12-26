<?php

namespace App\Http\Resources;

use App\Models\Invitation;
use Illuminate\Http\Request;

class InvitationResource extends ApiResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /**
         * @var Invitation $invitation
         */
        $invitation = $this->resource;

        /**
         * @var string $status
         */
        $status = match (true) {
            $invitation->accepted_at !== null => 'accepted',
            $invitation->revoked_at !== null => 'revoked',
            $invitation->expires_at < now() => 'expired',
            default => 'pending'
        };

        // Loaded here so the invite response and the list share one shape.
        $inviter = $invitation->loadMissing('inviter')->inviter;

        return [
            'id' => $invitation->id,
            'email' => $invitation->email,
            'role' => $invitation->role,
            'status' => $status,
            'invited_by' => [
                'id' => $inviter->id,
                'name' => $inviter->name,
            ],
            'expires_at' => $this->formatDate($invitation->expires_at),
            'accepted_at' => $this->formatDate($invitation->accepted_at),
            'revoked_at' => $this->formatDate($invitation->revoked_at),
            'created_at' => $this->formatDate($invitation->created_at),
        ];
    }
}
