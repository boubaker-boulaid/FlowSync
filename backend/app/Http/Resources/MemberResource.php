<?php

namespace App\Http\Resources;

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;

class MemberResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Member $member */
        $member = $this->resource;

        /** @var User $user */
        $user = $member->user;

        return [
            'id' => $member->id,
            'role' => $member->role,
            'created_at' => $this->formatDate($member->created_at),
            'updated_at' => $this->formatDate($member->updated_at),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ];
    }
}
