@extends('layouts.app')
@section('title', 'Change My Password')
@section('heading', 'Change My Password')
@section('content')
<a class="button secondary" href="{{ route('admin.manage.index') }}">&larr; Manage Shop</a>
<section class="panel" style="margin-top:20px;max-width:640px"><form method="POST" action="{{ route('admin.manage.password.update') }}">@csrf @method('PUT')
    <p>Choose a password with at least 8 characters. This changes only your own password.</p>
    <label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
    <label for="new_password">New password</label><input id="new_password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="255" required>
    <label for="password_confirmation">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="255" required>
    <div class="form-actions"><button type="submit">Change my password</button></div>
</form></section>
@endsection
