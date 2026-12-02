<?php

namespace App\Http\Middleware;

use App\Exceptions\RegistrationDisabled;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegistrationEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('flowsync.registration_enabled')) {
            throw new RegistrationDisabled;
        }

        return $next($request);
    }
}
