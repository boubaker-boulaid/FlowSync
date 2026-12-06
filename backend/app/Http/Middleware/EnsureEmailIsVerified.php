<?php

namespace App\Http\Middleware;

use App\Exceptions\EmailNotVerified;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Laravel's own middleware aborts with a plain 403, which clients could not tell apart from a low role
        if (! $request->user()?->hasVerifiedEmail()) {
            throw new EmailNotVerified;
        }

        return $next($request);
    }
}
