<?php

namespace App\Http\Middleware;

use App\Models\Member;
use App\Models\Workspace;
use App\Support\CurrentMember;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceMember
{
    /**
     * Checks that the user is a member in the workspace.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = $request->route('workspace');
        // The parameter stays a plain string unless the route action type-hints the model
        abort_if(! $workspace instanceof Workspace, 404);

        // 404, not 403: a non-member must not learn that this workspace exists
        $member = Member::where('workspace_id', $workspace->id)->where('user_id', $request->user()->id)->first()
            ?? throw (new ModelNotFoundException)->setModel(Workspace::class);

        // Store the member in CurrentMember so Policies and resources can read it
        app()->instance(CurrentMember::class, new CurrentMember($member));

        return $next($request);
    }
}
