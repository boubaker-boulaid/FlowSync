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

        return [
            'id' => $invitation->id,
            'email' => $invitation->email,
            'role' => $invitation->role,
            'status' => $status,
            'expires_at' => $this->formatDate($invitation->expires_at),
            'created_at' => $this->formatDate($invitation->created_at),
        ];
    }
}
