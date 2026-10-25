<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | Camayo Magic Touch</title>
    @include('partials.navigation')
    @include('partials.theme')
</head>
<body class="workspace-page">
    @include('partials.sidebar')
    @include('partials.dashboard-rail')
    <main class="content">
        <header class="topbar">
            <div><p class="eyebrow">PRINT SHOP / WORKSPACE</p><h1 class="page-title">@yield('heading')</h1></div>
            <details class="account-menu">
                <summary class="user-summary" aria-label="Account menu"><span class="admin-avatar"><x-icon name="user" /></span><span>{{ auth()->user()?->name }}<small>{{ ucfirst(auth()->user()?->role ?? '') }}</small></span><x-icon name="chevron-down" /></summary>
                <div class="account-menu-panel"><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><x-icon name="logout" /> Sign out</button></form></div>
            </details>
        </header>
        @if(session('success'))<div class="flash" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="errors" role="alert"><strong>Please check the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</body>
</html>
