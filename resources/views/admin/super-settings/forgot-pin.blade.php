@extends('layouts.app')
@section('title', 'Reset Settings PIN')
@section('heading', 'Reset Settings PIN')
@section('content')
<section class="panel" style="max-width:480px">
    <h2>Forgot your PIN?</h2>
    <p>Confirm your current password and choose a new six-digit PIN.</p>
    <form method="POST" action="{{ route('super-admin.settings.pin.reset') }}">
        @csrf
        <label for="reset_pin_password">Current password</label><input id="reset_pin_password" name="current_password" type="password" autocomplete="current-password" required>
        <label for="reset_pin">New six-digit PIN</label><input id="reset_pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required>
        <label for="reset_pin_confirmation">Confirm new PIN</label><input id="reset_pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required>
        <div class="form-actions"><a class="button secondary" href="{{ route('super-admin.settings') }}">Cancel</a><button type="submit">Reset PIN</button></div>
    </form>
</section>
@endsection
