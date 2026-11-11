@extends('admin.accounts.layout')

@section('title', 'Archived Accounts')
@section('heading', 'Archived Accounts')

@section('content')
<div class="toolbar">
    <a class="button secondary" href="{{ route('admin.accounts.index') }}">&larr; Back to Manage Accounts</a>
</div>
<div class="panel">
    <div class="toolbar">
        <form class="search search-control" role="search" method="GET" action="{{ route('admin.accounts.archived') }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search archived accounts..." aria-label="Search archived accounts">
            <button type="submit">Search</button>
        </form>
    </div>
    <table class="accounts-table">
        <thead><tr><th>Account</th><th>Email</th><th>Role</th><th>Status</th><th>Archived Date</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($accounts as $account)
            <tr>
                <td><strong>{{ $account->name }}</strong></td><td>{{ $account->email }}</td><td>{{ ucfirst($account->role) }}</td>
                <td><span class="status inactive-status">Archived</span></td><td>{{ $account->archived_at?->timezone('Asia/Manila')->format('M d, Y') ?? $account->updated_at->timezone('Asia/Manila')->format('M d, Y') }}</td>
                <td><form method="POST" action="{{ route('admin.accounts.restore', $account) }}" data-confirm="Restore this account?">@csrf @method('PATCH')<button class="button restore" type="submit">Restore</button></form></td>
            </tr>
        @empty
            <tr><td class="empty" colspan="6">No archived accounts found.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination"><span>Showing {{ $accounts->firstItem() ?? 0 }} to {{ $accounts->lastItem() ?? 0 }} of {{ $accounts->total() }}</span><span>@if ($accounts->previousPageUrl())<a href="{{ $accounts->previousPageUrl() }}">Previous</a>@endif @if ($accounts->nextPageUrl())<a href="{{ $accounts->nextPageUrl() }}">Next</a>@endif</span></div>
</div>
@endsection
