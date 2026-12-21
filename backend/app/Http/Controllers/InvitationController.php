<?php

namespace App\Http\Controllers;

use App\Actions\InviteMember;
use App\Http\Requests\Invitation\StoreInvitationRequest;
use App\Models\Workspace;
use Illuminate\Http\Response;

class InvitationController extends Controller
{
    public function store(Workspace $workspace, StoreInvitationRequest $request, InviteMember $inviteMember): Response
    {
        $validated = $request->validated();

        $invitation = $inviteMember->handle($workspace, $request->user(), $validated['email'], $validated['role']);

        return response([], 201);
    }
}
