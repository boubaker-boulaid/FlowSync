<?php

namespace App\Http\Responses;

use App\Http\Resources\ApiResource;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse as SuccessfulPasswordResetLinkRequestResponseContract;
use Override;

class SuccessfulPasswordResetLinkRequestResponse implements SuccessfulPasswordResetLinkRequestResponseContract
{
    #[Override]
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  mixed  $request
     */
    public function toResponse($request): JsonResponse
    {
        return (new ApiResource([
            'message' => 'If that email exists, a reset link has been sent.',
        ]))->toResponse($request)->setStatusCode(200);
    }
}
