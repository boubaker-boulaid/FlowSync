<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksPermission;

class WorkspacePolicy
{
    use ChecksPermission;

    // The role comes from the membership resolved for this request, so the arguments are not inspected
    public function view(User $user, Workspace $workspace): bool
    {
        return $this->allows(Permission::View);
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $this->allows(Permission::Admin);
    }

    public function transferOwnership(User $user, Workspace $workspace): bool
    {
        return $this->allows(Permission::Owner);
    }

    public function invite(User $user, Workspace $workspace): bool
    {
        return $this->allows(Permission::Admin);
    }
}
