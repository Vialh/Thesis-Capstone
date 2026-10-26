<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Forgot password | Camayo Magic Touch</title>
@include('partials.theme')
<link rel="stylesheet" href="{{ asset('css/password-setup.css') }}?v={{ filemtime(public_path('css/password-setup.css')) }}">
</head><body class="password-setup-page"><main class="password-setup">
<div class="studio-brand"><span class="brand-mark" aria-hidden="true">cm<span>t</span></span><span class="brand-name">Camayo Magic Touch<small>PRINTING SERVICES</small></span></div>
<section class="panel"><span class="setup-account-icon" aria-hidden="true"><x-icon name="user" /></span><h1>Forgot password</h1>
<p class="setup-intro">Enter the email you use to sign in as an employee.</p>
@if(session('success'))<div class="flash" role="status">{{ session('success') }}</div>@endif
<form method="POST" action="{{ route('password.request.store') }}">@csrf
<div class="password-entry"><label for="email">Email</label><div class="password-control"><input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="Enter your employee email" autocomplete="email" required maxlength="254" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror></div>
@error('email')<p class="field-error" id="email-error" role="alert">{{ $message }}</p>@enderror</div>
<button type="submit" class="setup-submit">Submit request</button></form>
<p class="setup-signout"><a href="{{ route('login') }}">Back to login</a></p></section></main></body></html>
