<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

class EnsureIpAllowlisted
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $allowlist = config('nexaerp.security.ip_allowlist', []);
        if (! is_array($allowlist) || $allowlist === []) {
            return $next($request);
        }

        $ip = $request->ip();
        if ($ip !== null && IpUtils::checkIp($ip, $allowlist)) {
            return $next($request);
        }

        abort(403, 'Access denied.');
    }
}

