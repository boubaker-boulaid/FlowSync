<?php

namespace App\Http\Controllers;

use App\Actions\TransferOwnership;
use App\Enums\AuditAction;
use App\Enums\Role;
use App\Exceptions\InvalidState;
use App\Http\Requests\Member\TransferOwnershipRequest;
use App\Http\Requests\Member\UpdateMemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use App\Models\Workspace;
use App\Services\AuditLogger;
use App\Support\CurrentMember;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    /**
     * List the Members of a Workspace.
     */
    public function index(Request $request, Workspace $workspace): AnonymousResourceCollection
    {
        Gate::authorize('view', $workspace);

        $list = new ListQuery($request, ['role', 'search'], [
            'name' => 'users.name',
            'created_at' => 'workspace_user.created_at',
        ]);

        $query = Member::query()
            ->join('users', 'users.id', '=', 'workspace_user.user_id')
            ->where('workspace_user.workspace_id', $workspace->id)
            ->select('workspace_user.*')
            ->with('user');

        if ($roleFilter = $list->filter('role')) {
            $query->whereIn('workspace_user.role', $this->roles($roleFilter));
        }

        if ($search = $list->filter('search')) {
            // Escape LIKE wildcards so a search for "100%" stays a prefix match.
            $prefix = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(function (Builder $query) use ($prefix): void {
                $query->where('users.name', 'like', $prefix)
                    ->orWhere('users.email', 'like', $prefix);
            });
        }

        $sort = $list->sort('name');

        $members = $query
            ->orderBy($sort['column'], $sort['direction'])
            ->orderBy('workspace_user.id')
            ->paginate($list->perPage());

        // Paginated collections skip ApiResource::with(), so add the request ID here.
        return MemberResource::collection($members)->additional([
            'meta' => [
                'request_id' => Context::get('request_id'),
            ],
        ]);
    }

    /**
     * @return list<string>
     */
    private function roles(string $value): array
    {
        $roles = array_map('trim', explode(',', $value));
        $allowed = array_column(Role::cases(), 'value');

        if (array_diff($roles, $allowed) !== []) {
            throw ValidationException::withMessages([
                'filter.role' => ['The role filter contains an unknown role.'],
            ]);
        }

        return $roles;
    }

    public function update(Workspace $workspace, Member $member, UpdateMemberRequest $request): MemberResource
    {
        // check if the user is allowed to update the workspace (throws 403 if not allowed)
        Gate::authorize('update', $workspace);

        $validated = $request->validated();

        $updatedMember = DB::transaction(function () use ($member, $validated) {
            // Re-read under a lock: an ownership transfer may have promoted this Member
            // after the route loaded it, and demoting them would leave no owner.
            $member = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($member->role === Role::Owner) {
                throw new InvalidState('owner', ['admin', 'builder', 'operator', 'viewer'], 'The owner cannot be re-roled. Transfer ownership first.');
            }

            $oldRole = $member->role;
            $member->update($validated);

            AuditLogger::record(AuditAction::MemberRoleChanged->value, 'member', $member->id, [
                'user_id' => $member->user_id,
                'from' => $oldRole,
                'to' => $validated['role'],
            ]);

            return $member;
        });

        return new MemberResource($updatedMember);
    }

    public function destroy(Workspace $workspace, Member $member): Response
    {
        $isSelf = $member->user_id === Auth::id();

        // Leaving needs no permission; removing someone else does.
        if (! $isSelf) {
            Gate::authorize('update', $workspace);
        }

        return DB::transaction(function () use ($member, $isSelf) {
            // Re-read under a lock: an ownership transfer may have promoted this Member
            // after the route loaded it, and removing them would leave no owner.
            $member = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($member->role === Role::Owner) {
                $message = $isSelf
                    ? 'The owner cannot leave the workspace. Transfer ownership first.'
                    : 'The owner cannot be removed. Transfer ownership first.';

                throw new InvalidState('owner', ['admin', 'builder', 'operator', 'viewer'], $message);
            }

            // The audit row keeps a snapshot, because the membership is gone afterwards.
            AuditLogger::record(AuditAction::MemberRemoved->value, 'member', $member->id, [
                'user_id' => $member->user_id,
                'user_name' => $member->user->name,
                'role' => $member->role,
                'self' => $isSelf,
            ]);
            $member->delete();

            return response()->noContent();
        });
    }

    public function transferOwnership(Workspace $workspace, TransferOwnershipRequest $request, TransferOwnership $transferOwnership): AnonymousResourceCollection
    {
        // The permission check lives in the Form Request, so it runs before validation.
        $currentOwner = app(CurrentMember::class)->member();
        // Scoped to the workspace, so another tenant's Member can never be picked.
        $target = $workspace->members()->whereKey($request->validated('member_id'))->firstOrFail();

        $transferOwnership->handle($workspace, $currentOwner, $target);

        return $this->index($request, $workspace);
    }
}
