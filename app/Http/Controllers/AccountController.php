<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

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

        return view('admin.accounts.index', compact('accounts', 'search'));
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
        $temporaryPassword = Str::random(32);

        User::create([
            'name' => $name,
            'username' => $validated['email'],
            'email' => $validated['email'],
            'password' => Hash::make($temporaryPassword),
            'role' => 'employee',
            'status' => 'active',
            'archived_at' => null,
            'must_change_password' => true,
        ]);

        return redirect()->route('admin.accounts.index')
            ->with('success', 'Employee account created successfully.')
            ->with('temporary_password', $temporaryPassword);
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
            'role' => 'employee',
            'status' => $user->status,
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
        $rules = [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
                Rule::unique('users', 'username')->ignore($user?->id),
            ],
        ];

        $rules['password'] = ['prohibited'];

        return $request->validate($rules);
    }

    private function ensureEmployee(User $user): void
    {
        abort_unless($user->role === 'employee', 404);
    }
}