<?php

namespace App\Actions;

use App\Enums\Role;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class CreateWorkspace
{
    public function handle(User $owner, string $name): Workspace
    {
        return DB::transaction(function () use ($owner, $name) {
            $workspace = Workspace::create([
                'name' => $name,
            ]);

            Member::create([
                'workspace_id' => $workspace->id,
                'user_id' => $owner->id,
                'role' => Role::Owner,
            ]);

            return $workspace;
        });
    }
}
