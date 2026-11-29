<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request): UserResource
    {
        $validated = $request->validated();

        $user = $request->user();
        $user->update([
            'name' => $validated['name'],
        ]);

        return UserResource::make($user);
    }
}
