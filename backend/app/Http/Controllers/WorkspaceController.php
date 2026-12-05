<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkspaceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Context;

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
}
