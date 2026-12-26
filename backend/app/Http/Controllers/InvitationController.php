<?php

namespace App\Http\Controllers;

use App\Actions\AcceptInvitation;
use App\Actions\InviteMember;
use App\Enums\AuditAction;
use App\Exceptions\InvalidState;
use App\Exceptions\InvitationExpired;
use App\Http\Requests\Invitation\StoreInvitationRequest;
use App\Http\Resources\AcceptedInvitationResource;
use App\Http\Resources\InvitationPreviewResource;
use App\Http\Resources\InvitationResource;
use App\Models\Invitation;
use App\Models\Workspace;
use App\Services\AuditLogger;
use App\Support\ListQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
    private const STATUSES = ['pending', 'accepted', 'revoked', 'expired'];

    /**
     * List the invitations of a Workspace, pending ones by default.
     */
    public function index(Request $request, Workspace $workspace): AnonymousResourceCollection
    {
        Gate::authorize('invite', $workspace);

        $list = new ListQuery($request, ['status'], [
            'created_at' => 'workspace_invitations.created_at',
        ]);

        $statuses = $this->statuses($list->filter('status') ?? 'pending');

        // Status is derived from three columns, so the filter rebuilds the same rule in SQL.
        $query = $workspace->invitations()
            ->with('inviter')
            ->where(function (Builder $query) use ($statuses): void {
                foreach ($statuses as $status) {
                    $query->orWhere(fn (Builder $q) => $this->applyStatus($q, $status));
                }
            });

        $sort = $list->sort('-created_at');

        $invitations = $query
            ->orderBy($sort['column'], $sort['direction'])
            ->orderBy('workspace_invitations.id')
            ->paginate($list->perPage());

        // Paginated collections skip ApiResource::with(), so add the request ID here.
        return InvitationResource::collection($invitations)->additional([
            'meta' => [
                'request_id' => Context::get('request_id'),
            ],
        ]);
    }

    public function store(Workspace $workspace, StoreInvitationRequest $request, InviteMember $inviteMember): JsonResponse
    {
        $validated = $request->validated();

        $invitation = $inviteMember->handle($workspace, $request->user(), $validated['email'], $validated['role']);

        return InvitationResource::make($invitation)->response()->setStatusCode(201);
    }

    public function destroy(Workspace $workspace, Invitation $invitation): Response
    {
        Gate::authorize('invite', $workspace);

        return DB::transaction(function () use ($invitation) {
            // Re-read under a lock: an acceptance may land between route binding and this write.
            $invitation = Invitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if ($invitation->accepted_at !== null || $invitation->revoked_at !== null) {
                throw new InvalidState(
                    $invitation->accepted_at !== null ? 'accepted' : 'revoked',
                    ['pending', 'expired'],
                    'Only an open invitation can be revoked.',
                );
            }

            $invitation->update(['revoked_at' => now()]);

            AuditLogger::record(AuditAction::MemberInvitationRevoked->value, 'member', $invitation->id, [
                'email' => $invitation->email,
                'role' => $invitation->role,
            ]);

            return response()->noContent();
        });
    }

    /**
     * @return list<string>
     */
    private function statuses(string $value): array
    {
        $statuses = array_map('trim', explode(',', $value));

        if (array_diff($statuses, self::STATUSES) !== []) {
            throw ValidationException::withMessages([
                'filter.status' => ['The status filter contains an unknown status.'],
            ]);
        }

        return $statuses;
    }

    /**
     * @param  Builder<Invitation>  $query
     */
    private function applyStatus(Builder $query, string $status): void
    {
        match ($status) {
            'accepted' => $query->whereNotNull('accepted_at'),
            'revoked' => $query->whereNull('accepted_at')->whereNotNull('revoked_at'),
            'expired' => $query->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '<=', now()),
            default => $query->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now()),
        };
    }

    public function preview(string $token): InvitationPreviewResource
    {
        $invitation = Invitation::where('token_hash', hash('sha256', $token))->firstOrFail();

        abort_if($invitation->revoked_at !== null, 404);
        abort_unless(Workspace::whereKey($invitation->workspace_id)->exists(), 404);

        if ($invitation->accepted_at !== null) {
            throw new InvalidState('accepted', ['pending']);
        }

        if ($invitation->expires_at->isPast()) {
            throw new InvitationExpired;
        }

        return InvitationPreviewResource::make($invitation);
    }

    public function accept(string $token, Request $request, AcceptInvitation $acceptInvitation): JsonResponse
    {
        $member = $acceptInvitation->handle($token, $request->user());

        return AcceptedInvitationResource::make($member)->response()->setStatusCode(200);
    }
}
