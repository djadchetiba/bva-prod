<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class StatelessApi
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Ensure no session is started for API requests
        if ($request->is('api/*')) {
            config(['session.driver' => 'array']);
        }
        
        return $next($request);
    }
}
