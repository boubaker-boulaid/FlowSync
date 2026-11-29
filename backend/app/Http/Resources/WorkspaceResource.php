<?php

namespace App\Http\Resources;

use App\Models\Workspace;
use Illuminate\Http\Request;

class WorkspaceResource extends ApiResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /**
         * @var Workspace $workspace
         */
        $workspace = $this->resource;

        return [
            'id' => $workspace->id,
            'name' => $workspace->name,
            'role' => $workspace->getAttribute('role'),
        ];
    }
}
