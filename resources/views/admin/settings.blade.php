@extends('layouts.settings-popup')
@section('title', 'Admin Settings')
@section('heading', 'Admin Settings')
@section('content')
<section class="panel" style="max-width:640px" data-admin-settings-content>

    <form method="POST" action="{{ route('admin.settings.update') }}" data-email-check-url="{{ route('admin.settings.verify-email') }}" data-password-check-url="{{ route('admin.settings.verify-password') }}">
        @csrf @method('PUT')
        <input type="hidden" name="_settings_popup" value="1">
        <div class="form-grid">
            <div><label for="admin_settings_name">Name</label><input id="admin_settings_name" name="name" data-saved-value="{{ $user->name }}" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name"></div>
            <div><label for="admin_settings_email">Email</label><input id="admin_settings_email" name="email" type="email" data-saved-value="{{ $user->email }}" value="{{ old('email', $user->email) }}" maxlength="254" required autocomplete="email"></div>
            <div class="full"><label for="admin_settings_current_password">Current password</label><input id="admin_settings_current_password" name="current_password" type="password" autocomplete="current-password" required></div>
            <div><label for="admin_settings_password">New password</label><input id="admin_settings_password" data-max-bytes="{{ config('hashing.driver', 'bcrypt') === 'bcrypt' ? 72 : 0 }}" name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password"><small>At least 8 characters, including an uppercase letter, a number, and a symbol.</small></div>
            <div><label for="admin_settings_confirmation">Confirm new password</label><input id="admin_settings_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="255" autocomplete="new-password" disabled></div>
        </div>

        <div class="form-actions"><a class="button secondary" data-settings-cancel href="{{ route('admin.dashboard') }}">Cancel</a><button type="submit" disabled>Save Settings</button></div>
    </form>
</section>

<script src="{{ asset('js/super-admin-settings-password.js') }}?v={{ filemtime(public_path('js/super-admin-settings-password.js')) }}" defer></script>
@endsection
