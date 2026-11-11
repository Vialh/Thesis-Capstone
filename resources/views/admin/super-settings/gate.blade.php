@extends('layouts.app')
@section('title', 'Super Admin Settings')
@section('heading', 'Super Admin Settings')
@section('content')
<section class="panel" style="max-width:480px">
    <h2>{{ $settingUp ? 'Create your six-digit PIN' : 'Enter your six-digit PIN' }}</h2>
    <p>{{ $settingUp ? 'Confirm your current password to create a PIN for your account settings.' : 'Enter your PIN to open your account settings.' }}</p>
    <form method="POST" action="{{ route('super-admin.settings.unlock') }}">
        @csrf
        @if($settingUp)
        <label for="settings_current_password">Current password</label><input id="settings_current_password" name="current_password" type="password" autocomplete="current-password" required>
        @endif
        <label for="settings_pin">Six-digit PIN</label><input id="settings_pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required>
        @if($settingUp)
        <label for="settings_pin_confirmation">Confirm PIN</label><input id="settings_pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required>
        @endif
        <div class="form-actions" style="align-items:center;flex-wrap:wrap">
            @unless($settingUp)
            <a href="{{ route('super-admin.settings.pin.forgot') }}" style="margin-right:auto">Forgot PIN?</a>
            @endunless
            <a class="button secondary" href="{{ route('admin.dashboard') }}">Cancel</a><button type="submit">{{ $settingUp ? 'Create PIN & Continue' : 'Unlock Settings' }}</button>
        </div>
    </form>
</section>
@endsection
