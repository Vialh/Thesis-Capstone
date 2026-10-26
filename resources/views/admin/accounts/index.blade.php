@extends('admin.accounts.layout')

@section('title', 'Manage Accounts')
@section('heading', 'Manage Accounts')

@section('content')
@if($temporaryPassword)
<section class="credential-note" aria-labelledby="temporary-password-heading">
    <h2 id="temporary-password-heading">Temporary password &mdash; copy it now</h2>
    <p>Give this password to {{ $temporaryPasswordEmail }}. It will not be shown again.</p>
    <div class="credential-copy"><input id="temporaryPassword" type="text" value="{{ $temporaryPassword }}" readonly aria-label="Temporary employee password" autocomplete="off" spellcheck="false"><button type="button" data-copy-password="temporaryPassword">Copy password</button></div>
    <p class="copy-status" role="status" aria-live="polite"></p>
</section>
<script src="{{ asset('js/account-onboarding.js') }}" defer></script>
@endif
<a class="button secondary" href="{{ route('admin.manage.index') }}">&larr; Manage Shop</a>
<div class="panel" style="margin-top:20px">
    <p>Add employees, edit details, change access, and archive accounts here.</p>
    <p><strong>Admin:</strong> manages the shop and accounts. <strong>Employee:</strong> handles sales and permitted inventory tasks. Keep at least one active Admin.</p>
    <div class="toolbar">
        <form class="search search-control" role="search" method="GET" action="{{ route('admin.accounts.index') }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search accounts..." aria-label="Search accounts">
            <button type="submit">Search</button>
        </form>
        <div class="actions">
            <a class="button secondary" href="{{ route('admin.password-recovery.index') }}">Password recovery requests</a>
            <a class="button secondary" href="{{ route('admin.accounts.archived') }}">Archived Accounts</a>
            <a class="button" href="{{ route('admin.accounts.create') }}">+ Add Employee</a>
        </div>
    </div>
    <table class="accounts-table centered-details-table">
        <thead><tr><th>Account</th><th>Email</th><th>Role</th><th>Status</th><th>Date Created</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($accounts as $account)
            <tr>
                <td><strong>{{ $account->name }}</strong></td>
                <td>{{ $account->email }}</td>
                <td>{{ ucfirst($account->role) }}</td>
                <td><span class="status active-status">Active</span></td>
                <td>{{ $account->created_at->format('M d, Y') }}</td>
                <td><div class="actions">
                    <a class="button secondary" href="{{ route('admin.accounts.edit', $account) }}">Edit details</a>
                    @if($account->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.accounts.archive', $account) }}" onsubmit="return confirm('Archive this account? This person will no longer be able to sign in.');">@csrf @method('PATCH')<button class="button danger" type="submit">Archive</button></form>
                    <details class="account-access-editor"><summary>Change access</summary>
                        <form method="POST" action="{{ route('admin.manage.access.update', $account) }}" onsubmit="return confirm('Save this access change? Admin access allows this person to manage the shop.');">@csrf @method('PATCH')
                            <label for="access_{{ $account->id }}">Account access</label><select id="access_{{ $account->id }}" name="role"><option value="employee" @selected($account->role === 'employee')>Employee</option><option value="admin" @selected($account->role === 'admin')>Admin</option></select>
                            <label for="confirm_{{ $account->id }}">Your password to confirm</label><input id="confirm_{{ $account->id }}" type="password" name="current_password" autocomplete="current-password" required>
                            <button type="submit" style="margin-top:10px">Save access</button>
                        </form>
                    </details>
                    @else <span class="muted">Your account</span> @endif
                </div></td>
            </tr>
        @empty
            <tr><td class="empty" colspan="6">No active accounts found.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pagination', ['paginator' => $accounts, 'label' => 'Account pages'])
</div>
@endsection
