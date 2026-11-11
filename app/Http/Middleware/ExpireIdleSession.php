<?php

namespace App\Http\Middleware;

use App\Models\LoginLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpireIdleSession
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()) {
            $lastActivity = (int) $request->session()->get('user_last_activity', now()->timestamp);
            if (now()->timestamp - $lastActivity >= 180) {
                $loginRoute = $request->user()->isAdmin() ? 'login.admin' : 'login';
                LoginLog::closeForRequest($request);
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $request->session()->put('login_route', $loginRoute);
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Your session expired after 3 minutes of inactivity.', 'login_url' => route($loginRoute)], 401);
                }

                return redirect()->route($loginRoute)->with('success', 'Your session expired after 3 minutes of inactivity. Please sign in again.');
            }

            // Automatic refreshes and image requests must not extend the idle timer.
            if ($request->routeIs('session.activity')) {
                $data = $request->validate(['idle_seconds' => 'required|integer|min:0|max:179']);
                $request->session()->put('user_last_activity', max($lastActivity, now()->timestamp - $data['idle_seconds']));
            } elseif ($request->isMethod('POST') || $request->header('Sec-Fetch-Mode') === 'navigate') {
                $request->session()->put('user_last_activity', now()->timestamp);
            } elseif (! $request->session()->has('user_last_activity')) {
                $request->session()->put('user_last_activity', $lastActivity);
            }
        }

        return $next($request);
    }
}
