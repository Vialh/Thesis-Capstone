<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | Camayo Magic Touch</title>
    @include('partials.theme')
</head>
<body class="workspace-page settings-popup-page">
    <main class="content settings-popup-content">
        <header class="settings-popup-heading">
            <div><p class="eyebrow">YOUR ACCOUNT</p><h1>@yield('heading')</h1></div>
            <button type="button" class="popup-close" data-close-settings aria-label="Close settings">&times;</button>
        </header>
        @if(session('success'))<div class="flash" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="errors" role="alert"><strong>Please check the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
        @include('partials.settings-confirmation')
    </main>
    <script src="{{ asset('js/settings-popup-content.js') }}?v={{ filemtime(public_path('js/settings-popup-content.js')) }}" defer></script>
</body>
</html>
