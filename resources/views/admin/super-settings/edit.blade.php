@extends('layouts.settings-popup')
@section('title', 'Super Admin Settings')
@section('heading', 'Super Admin Settings')
@section('content')
<div data-super-settings-content>

<div class="settings-popup-tabs" role="tablist" aria-label="Settings sections">
    <button type="button" role="tab" id="settingsAccountTab" data-settings-tab="account" aria-selected="true" aria-controls="settingsAccountPane">Account</button>
    <button type="button" role="tab" id="settingsPinTab" data-settings-tab="pin" aria-selected="false" aria-controls="settingsPinPane">Change PIN</button>
</div>
<section class="panel" id="settingsAccountPane" role="tabpanel" aria-labelledby="settingsAccountTab" data-settings-pane="account" style="max-width:640px">
    <form method="POST" action="{{ route('super-admin.settings.update') }}" data-email-check-url="{{ route('super-admin.settings.verify-email') }}" data-password-check-url="{{ route('super-admin.settings.verify-password') }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div><label for="settings_name">Name</label><input id="settings_name" name="name" data-saved-value="{{ $user->name }}" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name"></div>
            <div><label for="settings_email">Email</label><input id="settings_email" name="email" type="email" data-saved-value="{{ $user->email }}" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="email"></div>
            <div class="full"><label for="settings_password">Current password</label><input id="settings_password" name="current_password" type="password" autocomplete="current-password" required></div>
            <div><label for="settings_new_password">New password</label><input id="settings_new_password" data-max-bytes="{{ config('hashing.driver', 'bcrypt') === 'bcrypt' ? 72 : 0 }}" name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password"><small>At least 8 characters, including an uppercase letter, a number, and a symbol.</small></div>
            <div><label for="settings_password_confirmation">Confirm new password</label><input id="settings_password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="255" autocomplete="new-password" disabled></div>
        </div>
        <div class="form-actions"><a class="button secondary" data-settings-cancel href="{{ route('admin.dashboard') }}">Cancel</a><button type="submit" disabled>Save Settings</button></div>
    </form>
</section>
<section class="panel" id="settingsPinPane" role="tabpanel" aria-labelledby="settingsPinTab" data-settings-pane="pin" data-settings-compact style="max-width:640px" hidden>
    <form method="POST" action="{{ route('super-admin.settings.pin') }}" data-pin-settings-form data-password-check-url="{{ route('super-admin.settings.verify-password') }}" data-confirm="Change your settings PIN? You will need the new PIN to unlock settings next time." data-confirm-title="Change PIN?" data-confirm-cancel="Keep editing">
        @csrf @method('PUT')
        <div class="form-grid">
            <div class="full"><label for="pin_current_password">Current password</label><input id="pin_current_password" name="current_password" type="password" autocomplete="current-password" required></div>
            <div><label for="new_settings_pin">New six-digit PIN</label><input id="new_settings_pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required></div>
            <div><label for="new_settings_pin_confirmation">Confirm new PIN</label><input id="new_settings_pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required></div>
        </div>
        <div class="form-actions"><button type="button" class="secondary" data-close-settings>Cancel</button><button type="submit" disabled>Change PIN</button></div>
    </form>
</section>
</div>
<script src="{{ asset('js/super-admin-settings-pin.js') }}?v={{ filemtime(public_path('js/super-admin-settings-pin.js')) }}" defer></script>
<script src="{{ asset('js/super-admin-settings-password.js') }}?v={{ filemtime(public_path('js/super-admin-settings-password.js')) }}" defer></script>
<script src="{{ asset('js/super-admin-settings-lock.js') }}?v={{ filemtime(public_path('js/super-admin-settings-lock.js')) }}"
    data-super-settings-lock data-lock-url="{{ route('super-admin.settings.lock') }}"
    data-gate-url="{{ route('super-admin.settings') }}" data-csrf="{{ csrf_token() }}"
    data-lock-token="{{ session('super_admin_settings_lock_token') }}" defer></script>
@endsection
