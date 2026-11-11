<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PreserveBackgroundFlash
{
    public function handle(Request $request, Closure $next)
    {
        // Heartbeats and fetches must not consume feedback intended for the next page.
        if ($request->hasSession() && (
            $request->routeIs('session.activity') || $request->expectsJson() || $request->ajax()
            || in_array($request->header('Sec-Fetch-Mode'), ['cors', 'same-origin'], true)
        )) {
            $request->session()->reflash();
        }

        return $next($request);
    }
}
