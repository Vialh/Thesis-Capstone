<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class PasswordChangeController extends Controller
{
    public function edit(Request $request)
    {
        abort_unless($request->user()->role === 'employee', 403);

        return view('auth.change-password');
    }

    public function update(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'employee', 403);

        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'current_password'],
            'new_password' => [
                'required',
                'string',
                Password::min(8),
                'confirmed',
                'different:current_password',
            ],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput([]);
        }

        $user->update([
            'password' => Hash::make($validator->validated()['new_password']),
            'must_change_password' => false,
        ]);

        return redirect()->route('employee.dashboard')
            ->with('success', 'Your password has been changed successfully.');
    }
}
