<?php

namespace App\Http\Resources;

use App\Models\Member;
use App\Models\Workspace;
use Illuminate\Http\Request;

class AcceptedInvitationResource extends ApiResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /**
         * @var Member $member
         */
        $member = $this->resource;

        /**
         * @var Workspace $workspace
         */
        $workspace = $member->workspace;

        return [
            'workspace' => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'role' => $member->role,
            ],
        ];
    }
}
