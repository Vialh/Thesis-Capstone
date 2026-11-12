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
            <div><label for="role">Role</label><input id="role" value="{{ ucfirst($user->role) }}" readonly></div>
            @if(auth()->user()->isSuperAdmin())
            <div><label for="password">New Password (optional)</label><input id="password" type="password" name="password" minlength="8" maxlength="255" autocomplete="new-password"><small>At least 8 characters, including an uppercase letter, a number, and a symbol.</small></div>
            <div><label for="password_confirmation">Confirm New Password</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" maxlength="255" autocomplete="new-password"></div>
            @endif
            <div><label for="current_password">Your Current Password (required to change email or password)</label><input id="current_password" type="password" name="current_password" autocomplete="current-password"></div>
        </div>
        <div class="form-actions"><a class="button secondary" href="{{ route('admin.accounts.index') }}">Cancel</a><button type="submit">Save Changes</button></div>
    </form>
</div>
@endsection
