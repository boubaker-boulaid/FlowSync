<?php

namespace App\Http\Responses;

use App\Http\Resources\ApiResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\User;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Override;

class RegisterResponse implements RegisterResponseContract
{
    #[Override]
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  mixed  $request
     */
    public function toResponse($request)
    {
        /**
         * @var User $user
         */
        $user = $request->user();

        $membership = $user->memberships()->firstOrFail();
        $workspace = $membership->workspace()->firstOrFail();
        $workspace->setAttribute('role', $membership->getRawOriginal('role'));

        return (new ApiResource([
            'user' => UserResource::make($user)->resolve($request),
            'workspace' => WorkspaceResource::make($workspace)->resolve($request),
        ]))->toResponse($request)->setStatusCode(201);
    }
}
