<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountSessions;
use App\Support\PasswordPolicy;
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
            ->whereIn('role', ['admin', 'employee'])
            ->where('status', 'active')
            ->whereNull('archived_at')
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()->orderByDesc('id')
            ->paginate(5)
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
            ->whereIn('role', ['admin', 'employee'])
            ->where(function ($query) {
                $query->where('status', '!=', 'active')->orWhereNotNull('archived_at');
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('archived_at')->orderByDesc('id')
            ->paginate(5)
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
        $role = $validated['role'] ?? 'employee';
        $name = trim($validated['first_name'].' '.$validated['last_name']);
        $temporaryPassword = Str::password(20);

        User::create([
            'name' => $name,
            'username' => $validated['email'],
            'email' => $validated['email'],
            'password' => $temporaryPassword,
            'must_change_password' => true,
            'role' => $role,
            'status' => 'active',
            'archived_at' => null,
        ]);

        \App\Models\AdminAuditLog::record($role.'_created', $validated['email'], "Created an {$role} account for {$name}.");

        return redirect()->route('admin.accounts.index')->with([
            'success' => ucfirst($role).' account created successfully.',
            'temporary_password' => Crypt::encryptString($temporaryPassword),
            'temporary_password_email' => $validated['email'],
        ]);
    }

    public function edit(User $user)
    {
        $this->ensureManagedAccount($user);
        [$firstName, $lastName] = array_pad(explode(' ', $user->name, 2), 2, '');

        return view('admin.accounts.edit', compact('user', 'firstName', 'lastName'));
    }

    public function update(Request $request, User $user)
    {
        $this->ensureManagedAccount($user);
        $validated = $this->validateAccount($request, $user);

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $validated, $request) {
            $this->guardArchive($user, ($validated['status'] ?? $user->status) !== 'active');
            $user->update([
                'name' => trim($validated['first_name'].' '.$validated['last_name']),
                'username' => $validated['email'],
                'email' => $validated['email'],
                'password' => $validated['password'] ?? $user->password,
                'role' => $user->role,
                'status' => $validated['status'] ?? $user->status,
                'archived_at' => ($validated['status'] ?? $user->status) === 'active' ? null : ($user->archived_at ?? now()),
            ]);

            if ($user->status !== 'active' || $user->archived_at || ! empty($validated['password'])) {
                AccountSessions::revoke($user, $request);
            }

            if (! empty($validated['password'])) {
                \App\Models\PasswordRecoveryRequest::where('user_id', $user->id)->whereIn('status', ['pending', 'approved'])->update(['status' => 'superseded']);
            }

            \App\Models\AdminAuditLog::record('account_updated', $user->email, 'Updated account details for '.$user->name.'.');
        });
        return redirect()->route('admin.accounts.index')->with('success', 'Account updated successfully.');
    }

    public function archive(User $user)
    {
        $this->ensureManagedAccount($user);
        \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
            $this->guardArchive($user, true);
            $user->update(['status' => 'inactive', 'archived_at' => now()]);
            AccountSessions::revoke($user);

        \App\Models\AdminAuditLog::record('account_archived', $user->email, 'Archived account '.$user->name.'.');
        });
        return back()->with('success', 'Account archived successfully.');
    }

    public function restore(User $user)
    {
        $this->ensureManagedAccount($user);
        $user->update(['status' => 'active', 'archived_at' => null]);

        \App\Models\AdminAuditLog::record('account_restored', $user->email, 'Restored account '.$user->name.'.');
        return back()->with('success', 'Account restored successfully.');
    }

    private function validateAccount(Request $request, ?User $user = null): array
    {
        abort_if($user && $request->filled('password') && ! $request->user()->isSuperAdmin(), 403);
        $passwordRules = PasswordPolicy::rules(required: false);

        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id), Rule::unique('users', 'username')->ignore($user?->id)],
            'current_password' => $user && ($request->input('email') !== $user->email || $request->filled('password'))
                ? ['required', 'current_password'] : ['exclude'],
            'role' => ! $user && $request->user()->isSuperAdmin()
                ? ['sometimes', 'required', 'string', Rule::in(['admin', 'employee'])]
                : ['exclude'],
            'password' => $user ? $passwordRules : ['exclude'],
            'status' => $user ? ['sometimes', Rule::in(['active', 'inactive'])] : ['exclude'],
        ], ['password.regex' => PasswordPolicy::MESSAGE]);
    }

    private function ensureManagedAccount(User $user): void
    {
        abort_unless(in_array($user->role, ['admin', 'employee'], true), 404);
    }

    private function guardArchive(User $user, bool $archiving): void
    {
        if (! $archiving) return;
        $admins = User::whereIn('role', ['admin', 'super_admin'])->where('status', 'active')->whereNull('archived_at')->orderBy('id')->lockForUpdate()->get();
        $user->refresh();
        if ($user->isSuperAdmin() && User::where('role', 'super_admin')->where('status', 'active')->whereNull('archived_at')->count() <= 1) {
            throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Keep at least one active Super Admin.']);
        }
        if ($user->id === auth()->id()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'You cannot archive your own account.']);
        }
        if ($user->isAdmin() && $user->status === 'active' && ! $user->archived_at && $admins->count() <= 1) {
            throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Keep at least one active Admin to manage the shop.']);
        }
    }
}
