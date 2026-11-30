<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireMfa
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('fortify.mfa_enabled') && (! $request->user()->two_factor_confirmed_at || ! $request->user()->two_factor_secret)) {
            return redirect()->route('mfa.edit');
        }

        return $next($request);
    }
}
