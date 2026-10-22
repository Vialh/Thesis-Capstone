<button type="button" class="mobile-menu-toggle" aria-controls="workspaceSidebar" aria-expanded="false" aria-label="Open navigation"><x-icon name="menu" /><span>Menu</span></button>
<button type="button" class="mobile-menu-backdrop" aria-label="Close navigation" tabindex="-1" hidden></button>
<aside class="sidebar" id="workspaceSidebar" aria-label="Main navigation">
    <a class="studio-brand" href="{{ route('admin.dashboard') }}" aria-label="Camayo Magic Touch dashboard">
        <span class="brand-mark" aria-hidden="true">cm<span>t</span></span>
        <span class="brand-name">Camayo Magic Touch<small>PRINTING SERVICES</small></span>
    </a>
    <div class="nav-label">Workspace</div>
    <nav class="nav">
        @foreach([
            ['admin.dashboard', 'admin.dashboard*', 'home', 'Overview'],
            ['products.index', 'products.*', 'package', 'Products'],
            ['raw-materials.index', 'raw-materials.*', 'layers', 'Raw Materials'],
            ['sales.index', 'sales.*', 'wallet', 'Sales'],
        ] as [$route, $pattern, $icon, $label])
            <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) || ($route === 'admin.dashboard' && request()->routeIs('employee.dashboard')) ? 'active' : '' }}" @if(request()->routeIs($pattern)) aria-current="page" @endif title="{{ $label }}"><span class="nav-icon"><x-icon :name="$icon" /></span><span class="nav-text">{{ $label }}</span></a>
        @endforeach
        @if(auth()->user()?->role === 'admin')
            <div class="nav-label">Administration</div>
            <a href="{{ route('admin.accounts.index') }}" class="{{ request()->routeIs('admin.accounts.*') && !request()->routeIs('admin.accounts.archived') ? 'active' : '' }}" title="Accounts"><span class="nav-icon"><x-icon name="users" /></span><span class="nav-text">Accounts</span></a>
            <a href="{{ route('admin.accounts.archived') }}" class="{{ request()->routeIs('admin.accounts.archived') ? 'active' : '' }}" title="Archived Accounts"><span class="nav-icon"><x-icon name="archive" /></span><span class="nav-text">Archived Accounts</span></a>
        @endif
    </nav>
    <div class="sidebar-bottom">
        <div class="studio-caption"><span class="print-dots" aria-hidden="true"><i></i><i></i><i></i><i></i></span><span>The daily print desk.</span></div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="sign-out" aria-label="Sign out"><x-icon name="logout" /><span class="nav-text">Sign out</span></button></form>
    </div>
</aside>
