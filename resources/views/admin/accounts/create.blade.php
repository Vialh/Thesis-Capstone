@extends('admin.accounts.layout')

@section('title', 'Add Account')
@section('heading', 'Add Employee Account')

@section('content')
<div class="panel">
    <form method="POST" action="{{ route('admin.accounts.store') }}">
        @csrf
        <div class="form-grid">
            <div><label for="first_name">First Name</label><input id="first_name" name="first_name" value="{{ old('first_name') }}" required></div>
            <div><label for="last_name">Last Name</label><input id="last_name" name="last_name" value="{{ old('last_name') }}" required></div>
            <div><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required></div>
            <div><label for="role">Role</label><select id="role" name="role"><option value="employee">Employee</option></select></div>
            <div><label for="password">Sign-in Password</label><input id="password" type="password" name="password" minlength="8" required></div>
            <div><label for="password_confirmation">Confirm Password</label><input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required></div>
            <div><label for="status">Status</label><select id="status" name="status"><option value="active">Active</option></select></div>
        </div>
        <div class="form-actions"><a class="button secondary" href="{{ route('admin.accounts.index') }}">Cancel</a><button type="submit">Create Account</button></div>
    </form>
</div>
@endsection
