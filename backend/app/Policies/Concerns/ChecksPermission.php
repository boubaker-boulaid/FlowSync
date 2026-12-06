<?php

namespace App\Policies\Concerns;

use App\Enums\Permission;
use App\Support\CurrentMember;

trait ChecksPermission
{
    protected function allows(Permission $permission): bool
    {
        return app(CurrentMember::class)->can($permission);
    }
}
