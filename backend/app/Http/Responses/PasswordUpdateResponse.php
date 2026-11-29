<?php

namespace App\Http\Responses;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\PasswordUpdateResponse as PasswordUpdateResponseContract;
use Override;

class PasswordUpdateResponse implements PasswordUpdateResponseContract
{
    #[Override]
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  mixed  $request
     */
    public function toResponse($request): Response
    {
        // The new password is needed to invalidate sessions on other devices.
        Auth::guard('web')->logoutOtherDevices((string) $request->input('password'));

        return new Response('', 204);
    }
}
