<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));

        $accounts = User::query()
            ->where('role', 'employee')
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $encryptedPassword = $request->session()->pull('temporary_password');
        $temporaryPassword = $encryptedPassword ? Crypt::decryptString($encryptedPassword) : null;
        $temporaryPasswordEmail = $request->session()->pull('temporary_password_email');

        return response()->view('admin.accounts.index', compact('accounts', 'search', 'temporaryPassword', 'temporaryPasswordEmail'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function archived(Request $request)
    {
        $search = trim((string) $request->input('search'));

        $accounts = User::query()
            ->where('role', 'employee')
            ->where(function ($query) {
                $query->where('status', '!=', 'active')->orWhereNotNull('archived_at');
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('archived_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.accounts.archived', compact('accounts', 'search'));
    }

    public function create()
    {
        return view('admin.accounts.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateAccount($request);
        $name = trim($validated['first_name'].' '.$validated['last_name']);
        $temporaryPassword = Str::password(20);

        User::create([
            'name' => $name,
            'username' => $validated['email'],
            'email' => $validated['email'],
            'password' => $temporaryPassword,
            'must_change_password' => true,
            'role' => 'employee',
            'status' => 'active',
            'archived_at' => null,
        ]);

        return redirect()->route('admin.accounts.index')->with([
            'success' => 'Employee account created successfully.',
            'temporary_password' => Crypt::encryptString($temporaryPassword),
            'temporary_password_email' => $validated['email'],
        ]);
    }

    public function edit(User $user)
    {
        $this->ensureEmployee($user);
        [$firstName, $lastName] = array_pad(explode(' ', $user->name, 2), 2, '');

        return view('admin.accounts.edit', compact('user', 'firstName', 'lastName'));
    }

    public function update(Request $request, User $user)
    {
        $this->ensureEmployee($user);
        $validated = $this->validateAccount($request, $user);

        $user->update([
            'name' => trim($validated['first_name'].' '.$validated['last_name']),
            'username' => $validated['email'],
            'email' => $validated['email'],
            'password' => $validated['password'] ?? $user->password,
            'role' => 'employee',
            'status' => $validated['status'] ?? $user->status,
            'archived_at' => ($validated['status'] ?? $user->status) === 'active' ? null : ($user->archived_at ?? now()),
        ]);

        return redirect()->route('admin.accounts.index')->with('success', 'Employee account updated successfully.');
    }

    public function archive(User $user)
    {
        $this->ensureEmployee($user);
        $user->update(['status' => 'inactive', 'archived_at' => now()]);

        return back()->with('success', 'Employee account archived successfully.');
    }

    public function restore(User $user)
    {
        $this->ensureEmployee($user);
        $user->update(['status' => 'active', 'archived_at' => null]);

        return back()->with('success', 'Employee account restored successfully.');
    }

    private function validateAccount(Request $request, ?User $user = null): array
    {
        $passwordRules = ['nullable', 'string', 'min:8', 'confirmed'];

        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => $user ? $passwordRules : ['exclude'],
            'status' => $user ? ['sometimes', Rule::in(['active', 'inactive'])] : ['exclude'],
        ]);
    }

    private function ensureEmployee(User $user): void
    {
        abort_unless($user->role === 'employee', 404);
    }
}
