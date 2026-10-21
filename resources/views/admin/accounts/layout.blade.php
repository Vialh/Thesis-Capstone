<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - Camayo Magic Touch</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #f7f9fc; color: #172033; }
        .sidebar { width: 235px; height: 100vh; background: linear-gradient(180deg, #123d8f, #174fb5); color: white; position: fixed; left: 0; top: 0; display: flex; flex-direction: column; z-index: 100; }
        .logo { height: 95px; background: #10223c; display: flex; align-items: center; padding: 20px; font-size: 19px; font-weight: bold; line-height: 1.2; }
        .logo-icon { width: 38px; height: 38px; border: 3px solid white; border-radius: 8px; margin-right: 12px; display: flex; align-items: center; justify-content: center; font-size: 19px; }
        .nav { padding: 18px 10px; }
        .nav a { display: flex; align-items: center; gap: 14px; color: white; text-decoration: none; padding: 14px 16px; margin-bottom: 7px; border-radius: 7px; font-size: 15px; font-weight: bold; }
        .nav a:hover, .nav a.active { background: #2167ed; }
        .nav-icon { width: 24px; text-align: center; font-size: 20px; }
        .logout { margin-top: auto; padding: 15px 10px 25px; border-top: 1px solid rgba(255,255,255,.15); }
        .logout button { width: 100%; border: none; background: transparent; color: white; text-align: left; padding: 13px 16px; border-radius: 7px; font-size: 15px; font-weight: bold; cursor: pointer; }
        .logout button:hover { background: rgba(255,255,255,.12); }
        .content { margin-left: 235px; min-height: 100vh; padding: 28px 32px; }
        .topbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; }
        .page-title { font-size: 34px; font-weight: 700; margin: 0; }
        .admin { position: relative; display: flex; align-items: center; gap: 10px; font-size: 14px; cursor: pointer; }
        .admin-avatar { width: 34px; height: 34px; background: #e7ebf1; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #8792a3; font-size: 18px; }
        .admin-menu { display: none; position: absolute; top: calc(100% + 10px); right: 0; min-width: 140px; padding: 8px; background: white; border: 1px solid #e0e5ed; border-radius: 9px; box-shadow: 0 8px 20px rgba(23, 32, 51, 0.12); z-index: 110; }
        .admin.open .admin-menu { display: block; }
        .admin-menu button { display: block; width: 100%; padding: 10px 12px; border: 0; border-radius: 6px; background: transparent; color: #172033; font: inherit; text-align: left; cursor: pointer; }
        .admin-menu button:hover { background: #f1f4f9; }
        .admin-menu form { margin: 0; }
        .panel { background: white; border: 1px solid #e4e8ef; border-radius: 12px; padding: 24px; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 20px; }
        .search { display: flex; gap: 8px; flex: 1; max-width: 420px; }
        input, select { width: 100%; border: 1px solid #dce2ea; border-radius: 8px; padding: 11px 12px; font-size: 14px; background: white; }
        label { display: block; margin-bottom: 7px; font-size: 13px; font-weight: bold; }
        button, .button { border: 0; border-radius: 8px; padding: 11px 16px; background: #2167ed; color: white; font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
        .button.secondary { background: #eef3fb; color: #21457f; }
        .button.danger { background: #ef5350; }
        .button.restore { background: #1da34a; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 15px 12px; border-bottom: 1px solid #edf0f4; font-size: 14px; }
        th { color: #5f6c80; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
        .status { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .active-status { color: #15803d; background: #dcfce7; }
        .inactive-status { color: #b42318; background: #fee4e2; }
        .actions { display: flex; gap: 8px; align-items: center; }
        .actions form { margin: 0; }
        .flash { padding: 12px 16px; border-radius: 8px; background: #dcfce7; color: #166534; margin-bottom: 18px; }
        .errors { padding: 12px 16px; border-radius: 8px; background: #fee4e2; color: #b42318; margin-bottom: 18px; }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; }
        .form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px; }
        .pagination { display: flex; justify-content: space-between; align-items: center; margin-top: 20px; color: #6b7585; font-size: 13px; }
        .pagination a { color: #2167ed; text-decoration: none; margin-left: 14px; font-weight: bold; }
        .empty { text-align: center; color: #7d8797; padding: 35px; }
        @media (max-width: 800px) { .sidebar { width: 70px; } .logo { padding: 15px; justify-content: center; } .logo span, .nav-text { display: none; } .nav a { justify-content: center; padding: 15px 5px; } .logout button { text-align: center; } .content { margin-left: 70px; padding: 20px; } .topbar, .toolbar { align-items: flex-start; flex-direction: column; } .search { max-width: none; width: 100%; } .panel { padding: 16px; overflow-x: auto; } table { min-width: 820px; } .form-grid { grid-template-columns: 1fr; } }
    </style>
    @include('partials.navigation')
</head>
<body>
    <aside class="sidebar">
        <div class="logo"><div class="logo-icon"><x-icon name="crown" /></div><span>Camayo Magic<br>Touch</span></div>
        <nav class="nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><span class="nav-icon"><x-icon name="home" /></span><span class="nav-text">Home</span></a>
            <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.index') ? 'active' : '' }}"><span class="nav-icon"><x-icon name="package" /></span><span class="nav-text">Products</span></a>
            <a href="{{ route('raw-materials.index') }}" class="{{ request()->routeIs('raw-materials.*') ? 'active' : '' }}"><span class="nav-icon"><x-icon name="layers" /></span><span class="nav-text">Raw Materials</span></a>
            <a href="{{ route('sales.index') }}" class="{{ request()->routeIs('sales.index') ? 'active' : '' }}"><span class="nav-icon"><x-icon name="wallet" /></span><span class="nav-text">Sales</span></a>
            @if(auth()->user()->role === 'admin')
            <a href="{{ route('admin.accounts.index') }}" class="{{ request()->routeIs('admin.accounts.index', 'admin.accounts.create', 'admin.accounts.edit', 'admin.accounts.update') ? 'active' : '' }}"><span class="nav-icon"><x-icon name="users" /></span><span class="nav-text">Accounts</span></a>
            <a href="{{ route('admin.accounts.archived') }}" class="{{ request()->routeIs('admin.accounts.archived') ? 'active' : '' }}"><span class="nav-icon"><x-icon name="archive" /></span><span class="nav-text">Archived Accounts</span></a>
            @endif
        </nav>
    </aside>
    <main class="content">
        <header class="topbar"><h1 class="page-title">@yield('heading')</h1><div class="admin"><div class="admin-avatar"><x-icon name="user" /></div><span>{{ auth()->user()->name }}</span><span><x-icon name="chevron-down" /></span><div class="admin-menu"><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Logout</button></form></div></div></header>
        @if (session('success')) <div class="flash">{{ session('success') }}</div> @endif
        @if ($errors->any()) <div class="errors"><strong>Please correct the following:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
        @yield('content')
    </main>
    <script>
        const adminMenuToggle = document.querySelector('.admin');
        const setAdminMenuState = (isOpen) => adminMenuToggle.classList.toggle('open', isOpen);
        adminMenuToggle.addEventListener('click', (event) => {
            if (!event.target.closest('button')) setAdminMenuState(!adminMenuToggle.classList.contains('open'));
        });
        document.addEventListener('click', (event) => {
            if (!adminMenuToggle.contains(event.target)) setAdminMenuState(false);
        });
    </script>
</body>
</html>
