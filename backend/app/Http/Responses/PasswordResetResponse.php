<?php

namespace App\Http\Responses;

use App\Http\Resources\ApiResource;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\PasswordResetResponse as PasswordResetResponseContract;
use Override;

class PasswordResetResponse implements PasswordResetResponseContract
{
    public function __construct(private readonly string $status = '') {}

    #[Override]
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  mixed  $request
     */
    public function toResponse($request): JsonResponse
    {
        return (new ApiResource([
            'message' => trans($this->status),
        ]))->toResponse($request)->setStatusCode(200);
    }
}
