<?php

namespace App\Support;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Member;

class CurrentMember
{
    public function __construct(private readonly Member $member) {}

    public function member(): Member
    {
        return $this->member;
    }

    public function role(): Role
    {
        return $this->member->role;
    }

    public function can(Permission $permission): bool
    {
        return $this->role()->can($permission);
    }
}
