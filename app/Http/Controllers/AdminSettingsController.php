<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\PasswordRecoveryRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminSettingsController extends Controller
{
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
            'password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed', 'different:current_password', 'regex:/\p{Lu}/u', 'regex:/\p{N}/u', 'regex:/[^\p{L}\p{N}\s]/u'],
        ], ['password.regex' => 'Your password must contain at least one uppercase letter, one number, and one symbol.']);

        DB::transaction(function () use ($data, $request, $user) {
            $user->name = $data['name'];
            if ($user->email !== $data['email']) $user->email_verified_at = null;
            $user->email = $data['email'];
            $user->username = $data['email'];
            if (!empty($data['password'])) {
                $user->password = $data['password'];
                $user->remember_token = Str::random(60);
                PasswordRecoveryRequest::where('user_id', $user->id)->whereIn('status', ['pending', 'approved'])->update(['status' => 'superseded']);
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)
                        ->where('id', '!=', $request->session()->getId())->delete();
                }
            }
            $user->save();
            AdminAuditLog::record('account_updated', $user->email, 'Updated their own Admin account settings.');
        });
        $request->session()->regenerate();

        return redirect()->route('admin.settings')->with('success', 'Your account settings have been saved.');
    }
}
