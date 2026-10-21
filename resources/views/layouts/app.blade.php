<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | Camayo Magic Touch</title>
    @include('partials.navigation')
    @include('partials.theme')
</head>
<body>
    @include('partials.sidebar')
    <main class="content">
        <header class="topbar">
            <div><p class="eyebrow">PRINT SHOP / WORKSPACE</p><h1 class="page-title">@yield('heading')</h1></div>
            <div class="user-summary"><span class="admin-avatar"><x-icon name="user" /></span><span>{{ auth()->user()?->name }}<small>{{ ucfirst(auth()->user()?->role ?? '') }}</small></span></div>
        </header>
        @if(session('success'))<div class="flash" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="errors" role="alert"><strong>Please check the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</body>
</html>
