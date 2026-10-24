@extends('admin.accounts.layout')

@section('title', 'Accounts')
@section('heading', 'Accounts')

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
<div class="panel">
    <div class="toolbar">
        <form class="search search-control" role="search" method="GET" action="{{ route('admin.accounts.index') }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search employees..." aria-label="Search employees">
            <button type="submit">Search</button>
        </form>
        <div class="actions">
            <a class="button secondary" href="{{ route('admin.accounts.archived') }}">Archived Accounts</a>
            <a class="button" href="{{ route('admin.accounts.create') }}">+ Add Account</a>
        </div>
    </div>
    <table class="accounts-table centered-details-table">
        <thead><tr><th>Employee</th><th>Email</th><th>Role</th><th>Status</th><th>Date Created</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($accounts as $account)
            <tr>
                <td><strong>{{ $account->name }}</strong></td>
                <td>{{ $account->email }}</td>
                <td>{{ ucfirst($account->role) }}</td>
                <td><span class="status active-status">Active</span></td>
                <td>{{ $account->created_at->format('M d, Y') }}</td>
                <td><div class="actions"><a class="button secondary" href="{{ route('admin.accounts.edit', $account) }}">Edit</a><form method="POST" action="{{ route('admin.accounts.archive', $account) }}" onsubmit="return confirm('Archive this employee account?')">@csrf @method('PATCH')<button class="button danger" type="submit">Archive</button></form></div></td>
            </tr>
        @empty
            <tr><td class="empty" colspan="6">No active employee accounts found.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination"><span>Showing {{ $accounts->firstItem() ?? 0 }} to {{ $accounts->lastItem() ?? 0 }} of {{ $accounts->total() }}</span><span>@if ($accounts->previousPageUrl())<a href="{{ $accounts->previousPageUrl() }}">Previous</a>@endif @if ($accounts->nextPageUrl())<a href="{{ $accounts->nextPageUrl() }}">Next</a>@endif</span></div>
</div>
@endsection
