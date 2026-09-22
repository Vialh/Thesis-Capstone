<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f6f8fb;
            color: #172033;
        }
        .sidebar {
            width: 235px; height: 100vh; background: linear-gradient(180deg, #123d8f, #174fb5);
            color: white; position: fixed; left: 0; top: 0; display: flex; flex-direction: column;
        }
        .logo { height: 95px; background: #10223c; display: flex; align-items: center; padding: 20px; font-size: 19px; font-weight: bold; line-height: 1.2; }
        .logo-icon { width: 38px; height: 38px; border: 3px solid white; border-radius: 8px; margin-right: 12px; display: flex; align-items: center; justify-content: center; font-size: 19px; }
        .nav { padding: 18px 10px; }
        .nav a { display: flex; align-items: center; gap: 14px; color: white; text-decoration: none; padding: 14px 16px; margin-bottom: 7px; border-radius: 7px; font-size: 15px; font-weight: bold; }
        .nav a:hover, .nav a.active { background: #2167ed; }
        .nav-icon { width: 24px; text-align: center; font-size: 20px; }
        .logout { margin-top: auto; padding: 15px 10px 25px; border-top: 1px solid rgba(255,255,255,.15); }
        .logout button { width: 100%; border: none; background: transparent; color: white; text-align: left; padding: 13px 16px; border-radius: 7px; font-size: 15px; font-weight: bold; cursor: pointer; }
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
        button, .button { border: 0; border-radius: 8px; padding: 11px 16px; background: #2167ed; color: white; font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
        .button.secondary { background: #eef3fb; color: #21457f; }
        .button.danger { background: #ef5350; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 15px 12px; border-bottom: 1px solid #edf0f4; font-size: 14px; }
        th { color: #5f6c80; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
        .stock-pill { display: inline-flex; padding: 6px 10px; border-radius: 999px; font-size: 12px; font-weight: bold; }
        .in-stock { background: #dcfce7; color: #166534; }
        .low-stock { background: #fff7ed; color: #b45309; }
        .out-stock { background: #fee2e2; color: #991b1b; }
        .actions { display: flex; gap: 8px; align-items: center; }
        .muted { color: #6b7280; }
        .stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: white; border: 1px solid #e4e8ef; border-radius: 12px; padding: 18px; }
        .stat-label { color: #6b7280; font-size: 13px; }
        .stat-value { font-size: 26px; font-weight: 700; margin-top: 8px; }
        .chip-list { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px; }
        .chip { padding: 8px 12px; border-radius: 999px; background: #eef3fb; color: #21457f; font-size: 12px; font-weight: bold; }
        @media (max-width: 800px) { .sidebar { width: 70px; } .logo { padding: 15px; justify-content: center; } .logo span, .nav-text { display: none; } .nav a { justify-content: center; padding: 15px 5px; } .logout button { text-align: center; } .content { margin-left: 70px; padding: 20px; } .topbar, .toolbar { align-items: flex-start; flex-direction: column; } .search { max-width: none; width: 100%; } .panel { padding: 16px; overflow-x: auto; } table { min-width: 820px; } .stat-grid { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo"><div class="logo-icon">◇</div><span>Camayo Magic<br>Touch</span></div>
        <nav class="nav">
            <a href="{{ route('admin.dashboard') }}"><span class="nav-icon">⌂</span><span class="nav-text">Home</span></a>
            <a href="{{ route('products.index') }}" class="active"><span class="nav-icon">▤</span><span class="nav-text">Products</span></a>
            <a href="{{ route('reports.index') }}"><span class="nav-icon">▦</span><span class="nav-text">Reports</span></a>
            <a href="{{ route('sales.index') }}"><span class="nav-icon">₱</span><span class="nav-text">Sales</span></a>
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.accounts.index') }}"><span class="nav-icon">♙</span><span class="nav-text">Accounts</span></a>
                <a href="{{ route('admin.accounts.archived') }}"><span class="nav-icon">▣</span><span class="nav-text">Archived Accounts</span></a>
            @endif
        </nav>
    </aside>

    <main class="content">
        <header class="topbar">
            <h1 class="page-title">Product Inventory</h1>
            <div class="admin">
                <div class="admin-avatar">♟</div>
                <span>{{ auth()->user()->name ?? 'Admin' }}</span>
                <span>⌄</span>
                <div class="admin-menu" id="adminMenu"><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Logout</button></form></div>
            </div>
        </header>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Products</div>
        <div class="stat-value">{{ $products->count() }}</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Total Stock</div>
        <div class="stat-value">{{ $products->sum('stock') }}</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Low Stock</div>
        <div class="stat-value">
            {{ $products->where('stock', '>', 0)->filter(function ($product) {
                return $product->stock <= $product->low_stock_threshold;
            })->count() }}
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Out of Stock</div>
        <div class="stat-value">
            {{ $products->where('stock', 0)->count() }}
        </div>
    </div>
</div>

<div class="panel">
    <div class="toolbar">
        <div class="search">
            <input type="search"
                   placeholder="Search print item or SKU..."
                   aria-label="Search print item">
        </div>

        <a href="{{ route('products.create') }}" class="button">
            + Add Item
        </a>
    </div>

    <div class="chip-list">
        <span class="chip">All</span>
        <span class="chip">Business Cards</span>
        <span class="chip">Flyers</span>
        <span class="chip">Tarpaulin</span>
        <span class="chip">Stickers</span>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            @forelse($products as $product)
                <tr>
                    <td>
                        <strong>{{ $product->name }}</strong>

                        @if($product->description)
                            <div class="muted">
                                {{ $product->description }}
                            </div>
                        @endif
                    </td>

                    <td>
                        ₱ {{ number_format($product->price, 2) }}
                    </td>

                    <td>
                        {{ $product->stock }}
                    </td>

                    <td>
                        @if($product->stock <= 0)
                            <span class="stock-pill out-stock">
                                Out of Stock
                            </span>
                        @elseif($product->stock <= $product->low_stock_threshold)
                            <span class="stock-pill low-stock">
                                Low Stock
                            </span>
                        @else
                            <span class="stock-pill in-stock">
                                Available
                            </span>
                        @endif
                    </td>

                    <td>
                        <div class="actions">
                            <a href="{{ route('products.edit', $product) }}"
                               class="button secondary">
                                Edit
                            </a>

                            <form action="{{ route('products.destroy', $product) }}"
                                  method="POST"
                                  style="display:inline;">
                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        class="button danger"
                                        onclick="return confirm('Are you sure you want to remove this product?')">
                                    Remove
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>

            @empty
                <tr>
                    <td colspan="5" style="text-align:center; padding:30px;">
                        <div class="muted">
                            No products found.
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>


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
