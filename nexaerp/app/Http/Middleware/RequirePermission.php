<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequirePermission
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        if ($user instanceof \App\Models\User && $user->hasPermission($permission)) {
            return $next($request);
        }

        abort(403, 'Forbidden.');
    }
}

