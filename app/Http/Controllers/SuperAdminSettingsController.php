<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\AccountSessions;
use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SuperAdminSettingsController extends Controller
{
    public function verifyEmail(Request $request)
    {
        $user = $this->owner($request);
        abort_unless($this->unlocked($request), 403);
        $validator = validator($request->only('email'), [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id), Rule::unique('users', 'username')->ignore($user->id)],
        ]);
        return response()->json(['available' => $validator->passes()])->header('Cache-Control', 'no-store, private');
    }

    public function verifyPassword(Request $request)
    {
        $this->owner($request);
        abort_unless($this->unlocked($request), 403);
        $validator = validator($request->only('current_password'), ['current_password' => ['required', 'string', 'current_password']]);
        return response()->json(['valid' => $validator->passes()])->header('Cache-Control', 'no-store, private');
    }

    private function owner(Request $request): User
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        return $request->user();
    }

    public function gate(Request $request)
    {
        $user = $this->owner($request);
        $request->session()->forget(['super_admin_settings_until', 'super_admin_settings_pin_hash', 'super_admin_settings_lock_token']);
        return response()->view('admin.super-settings.gate', ['settingUp' => ! $user->settings_pin])
            ->header('Cache-Control', 'no-store, private');
    }

    public function unlock(Request $request)
    {
        $user = $this->owner($request);
        $key = 'super-admin-settings:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['pin' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        RateLimiter::hit($key, 300);
        if (! $user->settings_pin) {
            $data = $request->validate([
                'current_password' => ['required', 'current_password'],
                'pin' => ['required', 'string', 'regex:/^[0-9]{6}$/', 'confirmed'],
            ]);
            DB::transaction(function () use ($user, $data) {
                $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                if ($locked->settings_pin) {
                    throw ValidationException::withMessages(['pin' => 'A PIN has already been created. Enter your existing PIN.']);
                }
                $locked->forceFill(['settings_pin' => Hash::make($data['pin'])])->save();
            });
            $user->refresh();
        } else {
            $data = $request->validate(['pin' => ['required', 'string', 'regex:/^[0-9]{6}$/']]);
            if (! Hash::check($data['pin'], $user->settings_pin)) {
                throw ValidationException::withMessages(['pin' => 'The PIN is incorrect.']);
            }
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('super_admin_settings_until', now()->addMinutes(5)->timestamp);
        $request->session()->put('super_admin_settings_pin_hash', $user->settings_pin);
        $request->session()->put('super_admin_settings_lock_token', Str::random(40));
        return redirect()->route('super-admin.settings.edit');
    }

    public function lock(Request $request)
    {
        $this->owner($request);
        $data = $request->validate(['lock_token' => ['required', 'string', 'max:64']]);
        // A delayed event from an older page must not lock a newly unlocked page.
        if (hash_equals((string) $request->session()->get('super_admin_settings_lock_token', ''), $data['lock_token'])) {
            $request->session()->forget(['super_admin_settings_until', 'super_admin_settings_pin_hash', 'super_admin_settings_lock_token']);
        }
        return response()->noContent()->header('Cache-Control', 'no-store, private');
    }

    private function unlocked(Request $request): bool
    {
        return $request->user()->settings_pin
            && $request->session()->get('super_admin_settings_until', 0) > now()->timestamp
            && hash_equals($request->user()->settings_pin, (string) $request->session()->get('super_admin_settings_pin_hash', ''));
    }

    public function changePin(Request $request)
    {
        $user = $this->owner($request);
        if (! $this->unlocked($request)) return redirect()->route('super-admin.settings');
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'pin' => ['required', 'string', 'regex:/^[0-9]{6}$/', 'confirmed'],
        ]);
        if (Hash::check($data['pin'], $user->settings_pin)) {
            throw ValidationException::withMessages(['pin' => 'Choose a PIN different from your current PIN.']);
        }
        DB::transaction(function () use ($user, $data) {
            $user->forceFill(['settings_pin' => Hash::make($data['pin'])])->save();
            AdminAuditLog::record('account_pin_changed', $user->email, 'Changed their Super Admin settings PIN.');
        });
        $request->session()->forget(['super_admin_settings_until', 'super_admin_settings_pin_hash']);
        $request->session()->regenerate();
        return redirect()->route('super-admin.settings')->with('success', 'Your PIN has been changed. Enter your new PIN to unlock settings.');
    }

    public function forgotPin(Request $request)
    {
        $user = $this->owner($request);
        $request->session()->forget(['super_admin_settings_until', 'super_admin_settings_pin_hash']);
        if (! $user->settings_pin) return redirect()->route('super-admin.settings');
        return response()->view('admin.super-settings.forgot-pin')->header('Cache-Control', 'no-store, private');
    }

    public function resetPin(Request $request)
    {
        $user = $this->owner($request);
        $request->session()->forget(['super_admin_settings_until', 'super_admin_settings_pin_hash']);
        if (! $user->settings_pin) return redirect()->route('super-admin.settings');
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'pin' => ['required', 'string', 'regex:/^[0-9]{6}$/', 'confirmed'],
        ]);
        DB::transaction(function () use ($user, $data) {
            $user->forceFill(['settings_pin' => Hash::make($data['pin'])])->save();
            AdminAuditLog::record('account_pin_reset', $user->email, 'Reset their Super Admin settings PIN after confirming their password.');
        });
        RateLimiter::clear('super-admin-settings:'.$user->id);
        $request->session()->regenerate();
        return redirect()->route('super-admin.settings')->with('success', 'Your PIN has been reset. Enter your new PIN to unlock settings.');
    }

    public function edit(Request $request)
    {
        $user = $this->owner($request);
        if (! $this->unlocked($request)) return redirect()->route('super-admin.settings');
        return response()->view('admin.super-settings.edit', compact('user'))->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request)
    {
        $user = $this->owner($request);
        if (! $this->unlocked($request)) return redirect()->route('super-admin.settings');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id), Rule::unique('users', 'username')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'password' => ['required_with:password_confirmation', ...PasswordPolicy::rules(required: false), 'different:current_password'],
        ], ['password.regex' => PasswordPolicy::MESSAGE]);
        DB::transaction(function () use ($request, $user, $data) {
            $user->name = trim($data['name']);
            if ($user->email !== $data['email']) $user->email_verified_at = null;
            $user->email = $data['email'];
            $user->username = $data['email'];
            if (! empty($data['password'])) {
                $user->password = $data['password'];
                \App\Models\PasswordRecoveryRequest::where('user_id', $user->id)->whereIn('status', ['pending', 'approved'])->update(['status' => 'superseded']);
            }
            $user->save();
            if (! empty($data['password'])) AccountSessions::revoke($user, $request);
            AdminAuditLog::record('account_updated', $user->email, 'Updated their Super Admin account settings.');
        });
        $request->session()->forget('super_admin_settings_until');
        $request->session()->regenerate();
        return redirect()->route('admin.dashboard')->with('success', 'Your account settings have been saved.');
    }
}
