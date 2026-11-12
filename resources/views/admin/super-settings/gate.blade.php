@extends('layouts.settings-popup')
@section('title', 'Super Admin Settings')
@section('heading', 'Super Admin Settings')
@section('content')
<section class="panel {{ $settingUp ? '' : 'pin-unlock-panel' }}" data-settings-compact style="max-width:480px">
    <h2>{{ $settingUp ? 'Create your six-digit PIN' : 'Enter your six-digit PIN' }}</h2>

    <form method="POST" action="{{ route('super-admin.settings.unlock') }}">
        @csrf
        @if($settingUp)
        <label for="settings_current_password">Current password</label><input id="settings_current_password" name="current_password" type="password" autocomplete="current-password" required>
        @endif
        <div class="pin-entry-field">
            <label for="settings_pin">Six-digit PIN</label><input id="settings_pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required>
        </div>
        @if($settingUp)
        <label for="settings_pin_confirmation">Confirm PIN</label><input id="settings_pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required>
        @endif
        @unless($settingUp)
        <p class="pin-recovery"><a href="{{ route('super-admin.settings.pin.forgot') }}">Forgot PIN?</a></p>
        @endunless
        <div class="form-actions">
            <a class="button secondary" data-popup-cancel href="{{ route('admin.dashboard') }}">Cancel</a><button type="submit" @disabled(!$settingUp)>{{ $settingUp ? 'Create PIN & Continue' : 'Unlock Settings' }}</button>
        </div>
    </form>
</section>
<script src="{{ asset('js/settings-pin-unlock.js') }}?v={{ filemtime(public_path('js/settings-pin-unlock.js')) }}" defer></script>
@endsection
