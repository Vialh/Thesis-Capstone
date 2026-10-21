<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (auth()->user()?->must_change_password) {
            return redirect()->route('password.change');
        }
        return view('login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $loginField = filter_var($credentials['username'], FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'username';

        if (Auth::attempt([
            $loginField => $credentials['username'],
            'password' => $credentials['password'],
        ])) {
            $request->session()->regenerate();

            // Check if the account is archived
            if (Auth::user()->status !== 'active') {
                Auth::logout();

                return back()->withErrors([
                    'username' => 'This account has been archived.',
                ])->onlyInput('username');
            }

            // Redirect based on the user's role
            if (Auth::user()->must_change_password) {
                return redirect()->route('password.change');
            }
            if (Auth::user()->role === 'admin') {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('employee.dashboard');
        }

        return back()->withErrors([
            'username' => 'Invalid username or password.',
        ])->onlyInput('username');
    }

    public function showChangePassword(Request $request)
    {
        if (!$request->user()->must_change_password) {
            return redirect()->route($request->user()->role === 'admin' ? 'admin.dashboard' : 'employee.dashboard');
        }
        return response()->view('auth.change-password')->header('Cache-Control', 'no-store, private');
    }

    public function changePassword(Request $request)
    {
        abort_unless($request->user()->must_change_password, 403);
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);
        if (Hash::check($validated['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Choose a password different from your temporary password.']);
        }
        $request->user()->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();
        $request->session()->regenerate();

        return redirect()->route($request->user()->role === 'admin' ? 'admin.dashboard' : 'employee.dashboard')
            ->with('success', 'Your password has been changed successfully.');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
