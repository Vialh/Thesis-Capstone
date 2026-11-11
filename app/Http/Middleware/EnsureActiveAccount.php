<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && ($user->status !== 'active' || $user->archived_at)) {
            $loginRoute = $user->isAdmin() ? 'login.admin' : 'login';
            \App\Models\LoginLog::closeForRequest($request);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('login_route', $loginRoute);
            if ($request->expectsJson()) return response()->json(['message' => 'This account has been archived. Contact your administrator.', 'login_url' => route($loginRoute)], 401);

            return redirect()->route($loginRoute)->withErrors(['email' => 'This account has been archived. Contact your administrator.']);
        }

        return $next($request);
    }
}
