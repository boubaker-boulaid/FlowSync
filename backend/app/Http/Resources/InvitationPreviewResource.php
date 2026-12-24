<?php

namespace App\Http\Resources;

use App\Models\Invitation;
use Illuminate\Http\Request;

class InvitationPreviewResource extends ApiResource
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

        return [
            'workspace_name' => $invitation->workspace->name,
            'email' => $invitation->email,
            'role' => $invitation->role,
            'invited_by_name' => $invitation->inviter->name,
            'expires_at' => $this->formatDate($invitation->expires_at),
        ];
    }
}
