@extends('admin.accounts.layout')

@section('title', 'Manage Accounts')
@section('heading', 'Manage Accounts')

@section('content')
@if($temporaryPassword)
<section class="credential-note" aria-labelledby="temporary-password-heading">
    <h2 id="temporary-password-heading">Temporary password &mdash; copy it now</h2>
    <p>Give this password to {{ $temporaryPasswordEmail }}. It will not be shown again.</p>
    <div class="credential-copy"><input id="temporaryPassword" type="text" value="{{ $temporaryPassword }}" readonly aria-label="Temporary password" autocomplete="off" spellcheck="false"><button type="button" data-copy-password="temporaryPassword">Copy password</button></div>
    <p class="copy-status" role="status" aria-live="polite"></p>
</section>
<script src="{{ asset('js/account-onboarding.js') }}" defer></script>
@endif
<a class="button secondary" href="{{ route('admin.manage.index') }}">&larr; Manage Shop</a>
<div class="panel" style="margin-top:20px">
    <p>Add {{ auth()->user()->isSuperAdmin() ? 'admins and employees' : 'employees' }}, edit details, change access, and archive accounts here.</p>
    <p><strong>Admin:</strong> manages the shop and accounts. <strong>Employee:</strong> handles sales and permitted inventory tasks. Keep at least one active Admin.</p>
    <div class="toolbar">
        <form class="search search-control" role="search" method="GET" action="{{ route('admin.accounts.index') }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search accounts..." aria-label="Search accounts">
            <button type="submit">Search</button>
        </form>
        <div class="actions">
            @if(auth()->user()->isSuperAdmin())
            <a class="button secondary" href="{{ route('admin.password-recovery.index') }}">Password recovery requests</a>
            @endif
            <a class="button secondary" href="{{ route('admin.accounts.archived') }}">Archived Accounts</a>
            <button type="button" class="button" id="openAddAccount" aria-haspopup="dialog" aria-controls="addAccountDialog">+ {{ auth()->user()->isSuperAdmin() ? 'Add Account' : 'Add Employee' }}</button>
        </div>
    </div>
    <div data-live-region="accounts">
    <table class="accounts-table centered-details-table">
        <thead><tr><th>Account</th><th>Email</th><th>Role</th><th>Status</th><th>Date Created</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($accounts as $account)
            <tr>
                <td><strong>{{ $account->name }}</strong></td>
                <td>{{ $account->email }}</td>
                <td>{{ ucwords(str_replace('_', ' ', $account->role)) }}</td>
                <td><span class="status active-status">Active</span></td>
                <td>{{ $account->created_at->format('M d, Y') }}</td>
                <td><div class="actions">
                    @if(! $account->isSuperAdmin() || auth()->user()->isSuperAdmin())
                    <a class="button secondary" href="{{ route('admin.accounts.edit', $account) }}">Edit details</a>
                    @if($account->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.accounts.archive', $account) }}" data-confirm="Archive this account? This person will no longer be able to sign in.">@csrf @method('PATCH')<button class="button danger" type="submit">Archive</button></form>
                    @if(auth()->user()->isSuperAdmin() || $account->isAdmin())
                    <button type="button" class="button secondary" data-change-access data-account-id="{{ $account->id }}" data-account-name="{{ $account->name }}" data-account-role="{{ $account->role }}" data-access-url="{{ route('admin.manage.access.update', $account) }}" aria-haspopup="dialog" aria-controls="accountAccessDialog">Change access</button>
                    @endif
                    @else <span class="muted">Your account</span> @endif
                    @else <span class="muted">Super Admin</span> @endif
                </div></td>
            </tr>
        @empty
            <tr><td class="empty" colspan="6">No active accounts found.</td></tr>
        @endforelse
        </tbody>
    </table>
    @include('partials.pagination', ['paginator' => $accounts, 'label' => 'Account pages'])
    </div>
</div>
<dialog id="addAccountDialog" class="stock-adjust-dialog add-account-dialog" aria-labelledby="addAccountTitle">
    <div class="stock-adjust-header">
        <h2 id="addAccountTitle">{{ auth()->user()->isSuperAdmin() ? 'Add Account' : 'Add Employee' }}</h2>
        <button type="button" class="popup-close" id="closeAddAccount" aria-label="Close add account">&times;</button>
    </div>
    <div class="stock-adjust-body">
        @include('admin.accounts.create-form')
    </div>
</dialog>
<script>
(() => {
    const dialog = document.getElementById('addAccountDialog');
    const opener = document.getElementById('openAddAccount');
    opener.addEventListener('click', () => dialog.showModal());
    document.getElementById('closeAddAccount').addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', event => event.preventDefault());
    dialog.addEventListener('close', () => opener.focus());
    @if($errors->any() && old('_account_form') === 'create')
        dialog.showModal();
    @endif
})();
</script>
<dialog id="accountAccessDialog" class="stock-adjust-dialog account-access-dialog" aria-labelledby="accountAccessTitle" aria-describedby="accountAccessDescription">
    <div class="stock-adjust-header">
        <h2 id="accountAccessTitle">Change access</h2>
        <button type="button" class="popup-close" data-close-access aria-label="Close change access">&times;</button>
    </div>
    <div class="stock-adjust-body">
        <p id="accountAccessDescription">Update access for <strong id="accountAccessName"></strong>. {{ auth()->user()->isSuperAdmin() ? 'Admin access allows this person to manage the shop.' : 'Changing this account to Employee removes its Admin access.' }}</p>
        <form id="accountAccessForm" method="POST" class="material-stock-form">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_access_account" id="accessAccountId">
            <label for="accountAccessRole">Account access</label>
            <select id="accountAccessRole" name="role" required autofocus>
                @if(auth()->user()->isSuperAdmin())
                    <option value="super_admin">Super Admin</option>
                    <option value="admin">Admin</option>
                @endif
                <option value="employee">Employee</option>
            </select>
            @error('role')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            <label for="accountAccessPassword">Your password to confirm</label>
            <input id="accountAccessPassword" type="password" name="current_password" autocomplete="current-password" required>
            @error('current_password')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            <div class="stock-adjust-actions">
                <button type="submit">Save access</button>
            </div>
        </form>
    </div>
</dialog>
<script>
(() => {
    const dialog = document.getElementById('accountAccessDialog');
    const form = document.getElementById('accountAccessForm');
    const role = document.getElementById('accountAccessRole');
    const password = document.getElementById('accountAccessPassword');
    let opener;
    const open = button => {
        opener = button;
        form.action = button.dataset.accessUrl;
        document.getElementById('accessAccountId').value = button.dataset.accountId;
        document.getElementById('accountAccessName').textContent = button.dataset.accountName;
        role.value = button.dataset.accountRole;
        if (role.selectedIndex === -1) role.value = 'employee';
        password.value = '';
        dialog.showModal();
    };
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-change-access]');
        if (button) open(button);
    });
    dialog.querySelectorAll('[data-close-access]').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('cancel', event => event.preventDefault());
    dialog.addEventListener('close', () => { password.value = ''; opener?.focus(); });
    const failedAccount = @js($errors->any() ? (string) old('_access_account', '') : '');
    if (failedAccount) {
        const button = [...document.querySelectorAll('[data-change-access]')].find(button => button.dataset.accountId === failedAccount);
        if (button) {
            open(button);
            const submittedRole = @js(old('role', 'employee'));
            if ([...role.options].some(option => option.value === submittedRole)) role.value = submittedRole;
        }
    }
})();
</script>
@endsection
