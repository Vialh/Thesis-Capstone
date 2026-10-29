@extends('admin.accounts.layout')

@section('title', 'Edit Account')
@section('heading', 'Edit Account Details')

@section('content')
<div class="panel">
    <form method="POST" action="{{ route('admin.accounts.update', $user) }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div><label for="first_name">First Name</label><input id="first_name" name="first_name" value="{{ old('first_name', $firstName) }}" required></div>
            <div><label for="last_name">Last Name</label><input id="last_name" name="last_name" value="{{ old('last_name', $lastName) }}" required></div>
            <div><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
            <div><label for="role">Role</label><input id="role" value="{{ ucfirst($user->role) }}" readonly><small>To change access, use Change access in Manage Accounts.</small></div>
            @if(auth()->user()->isSuperAdmin())
            <div><label for="password">New Password <small>(leave blank to keep current)</small></label><input id="password" type="password" name="password" minlength="8"></div>
            <div><label for="password_confirmation">Confirm New Password</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8"></div>
            @endif
            <div><label for="status">Status</label><select id="status" name="status"><option value="active" @selected(old('status', $user->status) === 'active')>Active</option><option value="inactive" @selected(old('status', $user->status) !== 'active')>Archived</option></select></div>
        </div>
        <div class="form-actions"><a class="button secondary" href="{{ route('admin.accounts.index') }}">Cancel</a><button type="submit">Save Changes</button></div>
    </form>
</div>
@endsection
