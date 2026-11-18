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
            ['purchase-orders.index', 'purchase-orders.*', 'file', 'Purchase Orders'],
            ['sales.index', 'sales.*', 'wallet', 'Orders'],
            ['reports.index', 'reports.*', 'chart', 'Reports'],
        ] as [$route, $pattern, $icon, $label])
            <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) || ($route === 'admin.dashboard' && request()->routeIs('employee.dashboard')) ? 'active' : '' }}" @if(request()->routeIs($pattern) || ($route === 'admin.dashboard' && request()->routeIs('employee.dashboard'))) aria-current="page" @endif title="{{ $label }}"><span class="nav-icon"><x-icon :name="$icon" /></span><span class="nav-text">{{ $label }}</span></a>
        @endforeach
        @if(auth()->user()?->isAdmin())
            <div class="nav-label">Shop Controls</div>
            <a href="{{ route('admin.manage.index') }}" class="{{ request()->routeIs('admin.manage.*') ? 'active' : '' }}" @if(request()->routeIs('admin.manage.*')) aria-current="page" @endif title="Manage Shop"><span class="nav-icon"><x-icon name="home" /></span><span class="nav-text">Manage Shop</span></a>
            <a href="{{ route('admin.accounts.index') }}" class="{{ request()->routeIs('admin.accounts.*') ? 'active' : '' }}" @if(request()->routeIs('admin.accounts.*')) aria-current="page" @endif title="Manage Accounts"><span class="nav-icon"><x-icon name="users" /></span><span class="nav-text">Manage Accounts</span></a>
            <a href="{{ route('admin.backlogs.index') }}" class="{{ request()->routeIs('admin.backlogs.*') ? 'active' : '' }}" @if(request()->routeIs('admin.backlogs.*')) aria-current="page" @endif title="Backlogs"><span class="nav-icon"><x-icon name="file" /></span><span class="nav-text">Activity History</span></a>
        @endif
    </nav>
</aside>
