<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose your password | Camayo Magic Touch</title>
    @include('partials.theme')
    <link rel="stylesheet" href="{{ asset('css/password-setup.css') }}?v={{ filemtime(public_path('css/password-setup.css')) }}">
</head>
<body class="password-setup-page">
    <main class="password-setup">
        <div class="studio-brand"><span class="brand-mark" aria-hidden="true">cm<span>t</span></span><span class="brand-name">Camayo Magic Touch<small>PRINTING SERVICES</small></span></div>
        <section class="panel">
            <span class="setup-account-icon" aria-hidden="true"><x-icon name="user" /></span>
            <p class="eyebrow">YOUR FIRST SIGN-IN</p>
            <h1>Choose your password.</h1>
            <p class="setup-intro">Welcome, {{ auth()->user()->name }}. Set a password of your own before opening your workspace.</p>
            @if($errors->any())<div class="errors" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form method="POST" action="{{ route('password.change.store') }}" id="passwordSetupForm">
                @csrf
                <x-password-input id="current_password" label="Current or temporary password" autocomplete="current-password" />
                <x-password-input id="password" label="New password" />
                <x-password-input id="password_confirmation" label="Confirm new password" />
                <div class="password-requirements">
                    <strong>Password requirements</strong>
                    <ul><li data-rule="length">At least 8 characters</li><li data-rule="uppercase">At least one uppercase letter (A–Z)</li><li data-rule="number">At least one number (0–9)</li><li data-rule="symbol">At least one symbol (e.g. ! @ #)</li><li data-rule="different">Different from your temporary password</li><li data-rule="match">Both new passwords match</li></ul>
                </div>
                <button class="setup-submit" type="submit">Change password</button>
            </form>
            <form method="POST" action="{{ route('logout') }}" class="setup-signout">@csrf<button class="button secondary" type="submit">Sign out</button></form>
        </section>
    </main>
    <script src="{{ asset('js/account-onboarding.js') }}" defer></script>
</body>
</html>
