<?php

namespace App\Http\Middleware;

use App\Services\AccountSessions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $inactive = $user && ($user->status !== 'active' || $user->archived_at);
        $revoked = $user && ! hash_equals(AccountSessions::epoch($user), (string) $request->session()->get('account_session_epoch', 'initial'));
        if ($inactive || $revoked) {
            $message = $inactive ? 'This account has been archived. Contact your administrator.' : 'Your account access changed. Please sign in again.';
            $loginRoute = $user->isAdmin() ? 'login.admin' : 'login';
            \App\Models\LoginLog::closeForRequest($request);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('login_route', $loginRoute);
            if ($request->expectsJson()) return response()->json(['message' => $message, 'login_url' => route($loginRoute)], 401);

            return redirect()->route($loginRoute)->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
