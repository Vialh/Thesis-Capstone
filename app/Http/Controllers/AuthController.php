<?php

namespace App\Http\Controllers;

use App\Services\AccountSessions;
use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if (auth()->user()?->must_change_password) {
            return redirect()->route('password.change');
        }

        if ($request->user()) {
            return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'employee.dashboard');
        }

        $request->session()->put('login_route', $request->routeIs('login.admin') ? 'login.admin' : 'login');
        return view('login', ['loginRole' => $request->routeIs('login.admin') ? 'admin' : 'employee']);
    }

    public function login(Request $request)
    {
        if ($request->user()) {
            return $this->showLogin($request);
        }

        $loginRole = $request->routeIs('login.admin.submit') ? 'admin' : 'employee';
        $credentials = $request->validate([
            'email' => 'required|string|email|max:254',
            'password' => ['required', 'string', PasswordPolicy::inputRule()],
        ]);

        if (Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'role' => $loginRole === 'admin' ? ['admin', 'super_admin'] : 'employee',
        ])) {
            $request->session()->regenerate();

            // Check if the account is archived
            if (Auth::user()->status !== 'active' || Auth::user()->archived_at) {
                Auth::logout();

                return back()->withErrors([
                    'email' => 'This account has been archived.',
                ])->onlyInput('email');
            }

            $user = Auth::user();
            $login = \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
                $lockedUser = \App\Models\User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                AccountSessions::closeExpired($lockedUser);
                if (\App\Models\LoginLog::where('user_id', $user->id)->whereNull('signed_out_at')->exists()) {
                    return AccountSessions::ALREADY_SIGNED_IN;
                }
                $recovery = \App\Models\PasswordRecoveryRequest::where('user_id', $user->id)->where('status', 'approved')->latest('id')->lockForUpdate()->first();
                if ($recovery && $lockedUser->must_change_password) {
                    if ($recovery->used_at || !$recovery->expires_at || $recovery->expires_at->isPast()) {
                        return 'This temporary password has expired or has already been used. Request a new one from the administrator.';
                    }
                    $recovery->update(['used_at' => now()]);
                }
                return \App\Models\LoginLog::create([
                    'user_id' => $user->id, 'user_name' => $user->name,
                    'user_email' => $user->email, 'user_role' => $user->role, 'signed_in_at' => now(),
                ]);
            });
            if (is_string($login)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['email' => $login])
                    ->with('account_in_use', $login === AccountSessions::ALREADY_SIGNED_IN)->onlyInput('email');
            }
            $request->session()->put('login_log_id', $login->id);
            $request->session()->put('account_session_epoch', AccountSessions::epoch($user));
            $request->session()->put('user_last_activity', now()->timestamp);
            $request->session()->put('login_route', $user->isAdmin() ? 'login.admin' : 'login');
            $request->session()->put('shop_session_epoch', \Illuminate\Support\Facades\DB::table('shop_settings')->where('key', 'session_epoch')->value('value') ?? 'initial');

            // Redirect based on the user's role
            if (Auth::user()->must_change_password) {
                return redirect()->route('password.change');
            }
            if (Auth::user()->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('employee.dashboard');
        }

        return back()->withErrors([
            'email' => 'Invalid email or password.',
        ])->onlyInput('email');
    }

    public function showChangePassword(Request $request)
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'employee.dashboard');
        }

        return response()->view('auth.change-password')->header('Cache-Control', 'no-store, private');
    }

    public function changePassword(Request $request)
    {
        abort_unless($request->user()->must_change_password, 403);
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => PasswordPolicy::rules(),
        ], ['password.regex' => PasswordPolicy::MESSAGE]);
        if (Hash::check($validated['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Choose a password different from your temporary password.']);
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $validated) {
            $request->user()->forceFill([
                'password' => $validated['password'],
                'must_change_password' => false,
            ])->save();
            AccountSessions::revoke($request->user(), $request);
        });
        $request->session()->regenerate();

        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'employee.dashboard')
            ->with('success', 'Your password has been changed successfully.');
    }

    public function logout(Request $request)
    {
        $loginRoute = $request->user()?->isAdmin() ? 'login.admin' : 'login';
        \App\Models\LoginLog::closeForRequest($request);
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $request->session()->put('login_route', $loginRoute);

        return redirect()->route($loginRoute);
    }
}
