<?php

namespace App\Http\Middleware;

use App\Services\AccountSessions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureSingleAccountSession
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && !AccountSessions::touchCurrent($request)) {
            $loginRoute = $request->user()->isAdmin() ? 'login.admin' : 'login';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('login_route', $loginRoute);
            $message = 'This session has ended. Please sign in again.';
            if ($request->expectsJson()) return response()->json(['message' => $message, 'login_url' => route($loginRoute)], 401);
            return redirect()->route($loginRoute)->withErrors(['email' => $message]);
        }
        return $next($request);
    }
}
