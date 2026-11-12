@extends('layouts.app')
@section('title', 'Super Admin Settings')
@section('heading', 'Super Admin Settings')
@section('content')
<div data-super-settings-content>
<section class="panel" style="max-width:640px">
    <form method="POST" action="{{ route('super-admin.settings.update') }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div><label for="settings_name">Name</label><input id="settings_name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name"></div>
            <div><label for="settings_email">Email</label><input id="settings_email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="email"></div>
            <div class="full"><label for="settings_password">Current password</label><input id="settings_password" name="current_password" type="password" autocomplete="current-password" required></div>
            <div><label for="settings_new_password">New password (optional)</label><input id="settings_new_password" name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password"><small>At least 8 characters, including an uppercase letter, a number, and a symbol.</small></div>
            <div><label for="settings_password_confirmation">Confirm new password</label><input id="settings_password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="255" autocomplete="new-password"></div>
        </div>
        <div class="form-actions"><a class="button secondary" href="{{ route('super-admin.settings') }}">Lock Settings</a><button type="submit">Save Settings</button></div>
    </form>
</section>
<section class="panel" style="max-width:640px;margin-top:20px">
    <h2>Change PIN</h2>
    <form method="POST" action="{{ route('super-admin.settings.pin') }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div class="full"><label for="pin_current_password">Current password</label><input id="pin_current_password" name="current_password" type="password" autocomplete="current-password" required></div>
            <div><label for="new_settings_pin">New six-digit PIN</label><input id="new_settings_pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required></div>
            <div><label for="new_settings_pin_confirmation">Confirm new PIN</label><input id="new_settings_pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required></div>
        </div>
        <div class="form-actions"><button type="submit">Change PIN</button></div>
    </form>
</section>
</div>
<script src="{{ asset('js/super-admin-settings-lock.js') }}?v={{ filemtime(public_path('js/super-admin-settings-lock.js')) }}"
    data-super-settings-lock data-lock-url="{{ route('super-admin.settings.lock') }}"
    data-gate-url="{{ route('super-admin.settings') }}" data-csrf="{{ csrf_token() }}"
    data-lock-token="{{ session('super_admin_settings_lock_token') }}" defer></script>
@endsection
