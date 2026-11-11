<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ShopDataProtection
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()) {
        $epoch = DB::table('shop_settings')->where('key', 'session_epoch')->value('value') ?? 'initial';
        $previous = $request->session()->get('shop_session_epoch', 'initial');
        if ($request->user() && $previous !== $epoch) {
            $loginRoute = $request->user()->isAdmin() ? 'login.admin' : 'login';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('login_route', $loginRoute);
            if ($request->expectsJson()) return response()->json(['message' => 'Shop data was restored. Please sign in again.', 'login_url' => route($loginRoute)], 401);
            return redirect()->route($loginRoute)->withErrors(['email' => 'Shop data was restored. Please sign in again.']);
        }
        $request->session()->put('shop_session_epoch', $epoch);
        }
        if ($request->isMethodSafe()) return $next($request);
        // These requests do not mutate the shop data protected by restore operations.
        if ($request->routeIs('session.activity')) return $next($request);
        try {
            // Prevent sales, stock updates, and account edits from running during a restore.
            return Cache::lock('shop-data-write', 120)->block(10, fn () => $next($request));
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException $error) {
            abort(503, 'The shop is finishing another update. Please try again in a moment.');
        }
    }
}
