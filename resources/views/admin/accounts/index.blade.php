@extends('admin.accounts.layout')

@section('title', 'Accounts')
@section('heading', 'Accounts')

@section('content')
@if (session('temporary_password'))
    <div class="panel" style="margin-bottom: 20px; border-color: #f2c66d; background: #fffaf0;" role="status">
        <strong>Temporary password — copy it now</strong>
        <p>Provide this one-time password to the employee. It will not be shown again.</p>
        <code style="display: inline-block; padding: 10px 14px; background: white; border: 1px solid #e4e8ef; border-radius: 8px; font-size: 16px; user-select: all;">{{ session('temporary_password') }}</code>
    </div>
@endif
<div class="panel">
    <div class="toolbar">
        <form class="search" method="GET" action="{{ route('admin.accounts.index') }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search employees..." aria-label="Search employees">
            <button type="submit">Search</button>
        </form>
        <a class="button" href="{{ route('admin.accounts.create') }}">+ Add Account</a>
    </div>
    <table>
        <thead><tr><th>Employee</th><th>Email</th><th>Role</th><th>Status</th><th>Date Created</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($accounts as $account)
            <tr>
                <td><strong>{{ $account->name }}</strong></td>
                <td>{{ $account->email }}</td>
                <td>{{ ucfirst($account->role) }}</td>
                <td><span class="status active-status">Active</span></td>
                <td>{{ $account->created_at->format('M d, Y') }}</td>
                <td>
                    <div class="actions">
                        <a class="button secondary" href="{{ route('admin.accounts.edit', $account) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.accounts.archive', $account) }}" onsubmit="return confirm('Archive this employee account?')">@csrf @method('PATCH')<button class="button danger" type="submit">Archive</button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td class="empty" colspan="6">No active employee accounts found.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination"><span>Showing {{ $accounts->firstItem() ?? 0 }} to {{ $accounts->lastItem() ?? 0 }} of {{ $accounts->total() }}</span><span>@if ($accounts->previousPageUrl())<a href="{{ $accounts->previousPageUrl() }}">Previous</a>@endif @if ($accounts->nextPageUrl())<a href="{{ $accounts->nextPageUrl() }}">Next</a>@endif</span></div>
</div>
@endsection
