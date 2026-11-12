<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\PasswordRecoveryRequest;
use App\Services\AccountSessions;
use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminSettingsController extends Controller
{
    public function verifyEmail(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'admin', 403);
        $validator = validator($request->only('email'), [
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user->id), Rule::unique('users', 'username')->ignore($user->id)],
        ]);
        return response()->json(['available' => $validator->passes()])->header('Cache-Control', 'no-store, private');
    }

    public function verifyPassword(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $validator = validator($request->only('current_password'), ['current_password' => ['required', 'string', 'current_password']]);
        return response()->json(['valid' => $validator->passes()])->header('Cache-Control', 'no-store, private');
    }

    public function edit(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        return response()->view('admin.settings', ['user' => $request->user()])
            ->header('Cache-Control', 'no-store, private');
    }

    public function update(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'admin', 403);
        $request->merge(['name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name')]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user->id), Rule::unique('users', 'username')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'password' => ['required_with:password_confirmation', ...PasswordPolicy::rules(required: false), 'different:current_password'],
        ], ['password.regex' => PasswordPolicy::MESSAGE]);

        DB::transaction(function () use ($data, $request, $user) {
            $user->name = $data['name'];
            if ($user->email !== $data['email']) $user->email_verified_at = null;
            $user->email = $data['email'];
            $user->username = $data['email'];
            if (!empty($data['password'])) {
                $user->password = $data['password'];
                PasswordRecoveryRequest::where('user_id', $user->id)->whereIn('status', ['pending', 'approved'])->update(['status' => 'superseded']);
            }
            $user->save();
            if (! empty($data['password'])) AccountSessions::revoke($user, $request);
            AdminAuditLog::record('account_updated', $user->email, 'Updated their own Admin account settings.');
        });
        $request->session()->regenerate();

        return redirect()->route($request->boolean('_settings_popup') ? 'admin.dashboard' : 'admin.settings')->with('success', 'Your account settings have been saved.');
    }
}
