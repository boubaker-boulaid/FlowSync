<?php

namespace App\Http\Responses;

use App\Http\Resources\ApiResource;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse as EmailVerificationNotificationSentResponseContract;
use Override;

class EmailVerificationNotificationSentResponse implements EmailVerificationNotificationSentResponseContract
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
            'message' => 'Verification link sent.',
        ]))->toResponse($request)->setStatusCode(202);
    }
}
