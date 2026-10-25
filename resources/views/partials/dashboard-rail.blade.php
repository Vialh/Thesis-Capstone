<nav class="dashboard-rail" aria-label="Dashboard shortcuts">
    @foreach([
        ['admin.dashboard', 'admin.dashboard*', 'home', 'Overview'],
        ['products.index', 'products.*', 'package', 'Products'],
        ['raw-materials.index', 'raw-materials.*', 'layers', 'Raw Materials'],
        ['sales.index', 'sales.*', 'cart', 'Sales'],
        ['reports.index', 'reports.*', 'chart', 'Reports'],
    ] as [$route, $pattern, $icon, $label])
        <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) || ($route === 'admin.dashboard' && request()->routeIs('employee.dashboard')) ? 'active' : '' }}" aria-label="{{ $label }}" title="{{ $label }}"><x-icon :name="$icon" /></a>
    @endforeach
    @if(auth()->user()?->role === 'admin')
        <a href="{{ route('admin.accounts.index') }}" class="{{ request()->routeIs('admin.accounts.*') ? 'active' : '' }}" aria-label="Accounts" title="Accounts"><x-icon name="users" /></a>
    @endif
</nav>
