<?php

namespace App\Support;

use App\Models\Member;

class CurrentMember
{
    public function __construct(private readonly Member $member) {}

    public function member(): Member
    {
        return $this->member;
    }
}
