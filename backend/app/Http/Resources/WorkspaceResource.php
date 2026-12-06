<?php

namespace App\Http\Resources;

use App\Models\Workspace;
use App\Support\CurrentMember;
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
            // Tenant routes read the caller's membership; elsewhere the role is set on the model
            'role' => app()->bound(CurrentMember::class) ? app(CurrentMember::class)->role() : $workspace->getAttribute('role'),
            'demo_expires_at' => $this->formatDate($workspace->demo_expires_at),
            'created_at' => $this->formatDate($workspace->created_at),
            'deleted_at' => $this->formatDate($workspace->deleted_at),
        ];
    }
}
