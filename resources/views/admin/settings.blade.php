@extends('layouts.app')
@section('title', 'Admin Settings')
@section('heading', 'Admin Settings')
@section('content')
<section class="panel" style="max-width:640px">
    <p>Update your own account details. Enter your current password to save changes.</p>
    <form method="POST" action="{{ route('admin.settings.update') }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div><label for="admin_settings_name">Name</label><input id="admin_settings_name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name"></div>
            <div><label for="admin_settings_email">Email</label><input id="admin_settings_email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="254" required autocomplete="email"></div>
            <div class="full"><label for="admin_settings_current_password">Current password</label><input id="admin_settings_current_password" name="current_password" type="password" autocomplete="current-password" required></div>
            <div><label for="admin_settings_password">New password (optional)</label><input id="admin_settings_password" name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password" aria-describedby="admin_password_help"></div>
            <div><label for="admin_settings_confirmation">Confirm new password</label><input id="admin_settings_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="255" autocomplete="new-password"></div>
        </div>
        <p id="admin_password_help" class="muted">Leave the new password blank to keep your current one. A new password must have at least 8 characters, including an uppercase letter, a number, and a symbol.</p>
        <div class="form-actions"><a class="button secondary" href="{{ route('admin.dashboard') }}">Cancel</a><button type="submit">Save Settings</button></div>
    </form>
</section>
@endsection
