<?php

namespace App\Http\Controllers;

use App\Actions\CreateWorkspace;
use App\Enums\Role;
use App\Http\Requests\Workspace\StoreWorkspaceRequest;
use App\Http\Requests\Workspace\UpdateWorkspaceRequest;
use App\Http\Resources\WorkspaceResource;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Gate;

class WorkspaceController extends Controller
{
    /**
     * List the workspaces the signed-in user belongs to.
     */
    public function index(Request $request): ResourceCollection
    {
        $workspaces = $request->user()->workspaces;
        // The role lives on the membership row, so copy it to where the resource reads it
        $workspaces->each(fn ($ws) => $ws->setAttribute('role', $ws->pivot->role));

        // Collections skip ApiResource::with(), so the request ID is added here
        return WorkspaceResource::collection($workspaces)->additional([
            'meta' => [
                'request_id' => Context::get('request_id'),
            ],
        ]);
    }

    public function store(StoreWorkspaceRequest $request, CreateWorkspace $createWorkspace): JsonResponse
    {
        $workspace = $createWorkspace->handle($request->user(), $request->validated('name'));
        // No membership middleware runs here, and the creator is always the owner
        $workspace->setAttribute('role', Role::Owner);

        return WorkspaceResource::make($workspace)->response()->setStatusCode(201);
    }

    public function show(Workspace $workspace): WorkspaceResource
    {
        Gate::authorize('view', $workspace);

        return WorkspaceResource::make($workspace);
    }

    public function update(UpdateWorkspaceRequest $request, Workspace $workspace): WorkspaceResource
    {
        $workspace->update($request->validated());

        return WorkspaceResource::make($workspace);
    }
}
