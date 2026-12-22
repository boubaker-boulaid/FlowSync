<?php

namespace App\Http\Controllers;

use App\Actions\InviteMember;
use App\Http\Requests\Invitation\StoreInvitationRequest;
use App\Http\Resources\InvitationResource;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;

class InvitationController extends Controller
{
    public function store(Workspace $workspace, StoreInvitationRequest $request, InviteMember $inviteMember): JsonResponse
    {
        $validated = $request->validated();

        $invitation = $inviteMember->handle($workspace, $request->user(), $validated['email'], $validated['role']);

        return InvitationResource::make($invitation)->response()->setStatusCode(201);
    }
}
