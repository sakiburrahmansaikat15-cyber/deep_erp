<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureTwoFactorVerified
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()) {
            return $next($request);
        }

        // Allow the challenge flow (and logout) without completing 2FA.
        if ($request->routeIs('two-factor.challenge.*') || $request->routeIs('logout')) {
            return $next($request);
        }

        /** @var \App\Models\User $user */
        $user = $request->user();
        $twoFactor = $user->twoFactorAuthentication;

        if ($twoFactor && $twoFactor->enabled_at && ! $request->session()->get('2fa_passed', false)) {
            return redirect()->route('two-factor.challenge.create');
        }

        return $next($request);
    }
}

