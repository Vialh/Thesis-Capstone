@extends('admin.accounts.layout')

@section('title', 'Archived Accounts')
@section('heading', 'Archived Accounts')

@section('content')
<div class="panel">
    <div class="toolbar">
        <form class="search search-control" role="search" method="GET" action="{{ route('admin.accounts.archived') }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search archived employees..." aria-label="Search archived employees">
            <button type="submit">Search</button>
        </form>
        <a class="button secondary" href="{{ route('admin.accounts.index') }}">View Active Accounts</a>
    </div>
    <table class="accounts-table">
        <thead><tr><th>Employee</th><th>Email</th><th>Role</th><th>Status</th><th>Archived Date</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($accounts as $account)
            <tr>
                <td><strong>{{ $account->name }}</strong></td><td>{{ $account->email }}</td><td>{{ ucfirst($account->role) }}</td>
                <td><span class="status inactive-status">Archived</span></td><td>{{ optional($account->archived_at)->format('M d, Y') ?? $account->updated_at->format('M d, Y') }}</td>
                <td><form method="POST" action="{{ route('admin.accounts.restore', $account) }}" onsubmit="return confirm('Restore this employee account?')">@csrf @method('PATCH')<button class="button restore" type="submit">Restore</button></form></td>
            </tr>
        @empty
            <tr><td class="empty" colspan="6">No archived employee accounts found.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination"><span>Showing {{ $accounts->firstItem() ?? 0 }} to {{ $accounts->lastItem() ?? 0 }} of {{ $accounts->total() }}</span><span>@if ($accounts->previousPageUrl())<a href="{{ $accounts->previousPageUrl() }}">Previous</a>@endif @if ($accounts->nextPageUrl())<a href="{{ $accounts->nextPageUrl() }}">Next</a>@endif</span></div>
</div>
@endsection
