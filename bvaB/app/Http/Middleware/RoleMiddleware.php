<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $allowedRoles = array_map('trim', array_slice(func_get_args(), 2));
        $user = $request->user();

        if (! $user || ! in_array($user->role, $allowedRoles, true)) {
            abort(403, 'Insufficient role permissions.');
        }

        return $next($request);
    }
}
