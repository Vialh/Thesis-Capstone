<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Reports | Camayo MagicTouch</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f7f9fc;
            color: #172033;
        }

        .sidebar {
            width: 235px;
            height: 100vh;
            background: linear-gradient(180deg, #123d8f, #174fb5);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            display: flex;
            flex-direction: column;
        }

        .logo {
            min-height: 95px;
            background: #10223c;
            display: flex;
            align-items: center;
            padding: 20px;
            font-size: 19px;
            font-weight: bold;
            line-height: 1.2;
        }

        .logo-icon {
            width: 38px;
            height: 38px;
            border: 3px solid white;
            border-radius: 8px;
            margin-right: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }

        .nav {
            padding: 18px 10px;
        }

        .nav a {
    display: flex;
    align-items: center;
    gap: 15px;
    color: white;
    text-decoration: none;
    padding: 14px 16px;
    margin-bottom: 7px;
    border-radius: 7px;
    font-size: 15px;
    font-weight: bold;
}

        .nav a:hover,
        .nav a.active {
            background: #2167ed;
        }

        .nav-icon {
            width: 24px;
            text-align: center;
            font-size: 19px;
            flex-shrink: 0;
        }

        .logout {
            margin-top: auto;
            padding: 15px 10px 20px;
            border-top: 1px solid rgba(255,255,255,.15);
        }

        .logout button {
            width: 100%;
            border: none;
            background: transparent;
            color: white;
            text-align: left;
            padding: 13px 16px;
            border-radius: 7px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        .logout button:hover {
            background: #2167ed;
        }

        .content {
            margin-left: 235px;
            min-height: 100vh;
            padding: 28px 32px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 25px;
        }

        .page-title {
            font-size: 30px;
            font-weight: 700;
            margin: 0;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .pdf-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 18px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        .admin {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            cursor: pointer;
        }

        .admin-avatar {
            width: 34px;
            height: 34px;
            background: #e7ebf1;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8792a3;
            font-size: 18px;
        }

        .admin-menu {
            display: none;
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            min-width: 140px;
            padding: 8px;
            background: white;
            border: 1px solid #e0e5ed;
            border-radius: 9px;
            box-shadow: 0 8px 20px rgba(23, 32, 51, 0.12);
            z-index: 110;
        }

        .admin.open .admin-menu {
            display: block;
        }

        .admin-menu button {
            display: block;
            width: 100%;
            padding: 10px 12px;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: #172033;
            font: inherit;
            text-align: left;
            cursor: pointer;
        }

        .admin-menu button:hover {
            background: #f1f4f9;
        }

        .admin-menu form {
            margin: 0;
        }

        .section-title {
            margin: 0 0 15px;
            font-size: 19px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: white;
            border: 1px solid #e4e8ef;
            border-radius: 12px;
            padding: 20px;
        }

        .stat-label {
            color: #6b7280;
            font-size: 13px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            margin-top: 10px;
        }

        .panel {
            background: white;
            border: 1px solid #e4e8ef;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 24px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px 12px;
            border-bottom: 1px solid #edf0f4;
            text-align: left;
            font-size: 14px;
            white-space: nowrap;
        }

        th {
            color: #5f6c80;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .04em;
            background: #fafbfd;
        }

        .tag {
            display: inline-block;
            border-radius: 999px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: bold;
        }

        .tag-normal {
            background: #ecfdf5;
            color: #166534;
        }

        .tag-low {
            background: #fff7ed;
            color: #c2410c;
        }

        .tag-out {
            background: #fef2f2;
            color: #b91c1c;
        }

        .tag-in {
            background: #ecfdf5;
            color: #166534;
        }

        .tag-stock-out {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .empty {
            text-align: center;
            color: #6b7280;
            padding: 25px;
        }

        .quick-links {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 22px;
        }

        .quick-links a {
            text-decoration: none;
            color: #174fb5;
            background: white;
            border: 1px solid #dbe5f5;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 14px;
            font-weight: bold;
        }

        .quick-links a:hover {
            background: #edf4ff;
        }

        @media (max-width: 1100px) {
            .grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 800px) {
            .sidebar {
                width: 70px;
            }

            .logo {
                padding: 15px;
                justify-content: center;
            }

            .logo span,
            .nav-text {
                display: none;
            }

            .nav a {
                justify-content: center;
                padding: 14px 5px;
            }

            .logout button {
                text-align: center;
                padding: 12px 5px;
            }

            .content {
                margin-left: 70px;
                padding: 20px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .topbar-actions {
                flex-wrap: wrap;
            }
        }

        @media (max-width: 500px) {
            .grid {
                grid-template-columns: 1fr;
            }

            .content {
                padding: 15px;
            }

            .page-title {
                font-size: 25px;
            }

            .panel {
                padding: 15px;
            }
        }
        .report-filters {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    gap: 16px;
    margin-bottom: 24px;
}

.filter-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 150px;
}

.filter-field label {
    font-size: 14px;
    font-weight: bold;
    color: #374151;
}

.filter-field select,
.filter-field input {
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    font-size: 14px;
    background: white;
}

.filter-actions {
    display: flex;
    gap: 10px;
}

.filter-button {
    padding: 11px 16px;
    border: none;
    border-radius: 7px;
    background: #174fb5;
    color: white;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
}

.filter-button:hover {
    background: #123d8f;
}

.filter-reset {
    background: #e5e7eb;
    color: #172033;
}

.filter-reset:hover {
    background: #d1d5db;
}
    </style>
</head>

<body>

    <aside class="sidebar">
        <div class="logo">
            <div class="logo-icon"><x-icon name="crown" /></div>
            <span>Camayo Magic<br>Touch</span>
        </div>

        <nav class="nav">

    {{-- Home --}}
    <a href="{{ route('admin.dashboard') }}">
        <span class="nav-icon"><x-icon name="home" /></span>
        <span class="nav-text">Home</span>
    </a>

    {{-- Products --}}
    <a href="{{ route('products.index') }}">
        <span class="nav-icon"><x-icon name="package" /></span>
        <span class="nav-text">Products</span>
    </a>

    {{-- Reports --}}
    <a href="{{ route('reports.index') }}" class="active">
        <span class="nav-icon"><x-icon name="chart" /></span>
        <span class="nav-text">Reports</span>
    </a>

    {{-- Sales --}}
    <a href="{{ route('sales.index') }}">
        <span class="nav-icon"><x-icon name="wallet" /></span>
        <span class="nav-text">Sales</span>
    </a>

    {{-- Admin Accounts --}}
    @if(auth()->user()->role === 'admin')

        <a href="{{ route('admin.accounts.index') }}">
            <span class="nav-icon"><x-icon name="users" /></span>
            <span class="nav-text">Accounts</span>
        </a>

        <a href="{{ route('admin.accounts.archived') }}">
            <span class="nav-icon"><x-icon name="archive" /></span>
            <span class="nav-text">Archived Accounts</span>
        </a>

    @endif

</nav>
</aside>    



    <main class="content">

        <header class="topbar">
            <h1 class="page-title">Inventory Reports</h1>

            <div class="topbar-actions">
                <button type="button" class="pdf-button">
                    <x-icon name="file" /> Generate PDF
                </button>

                <div class="admin" id="adminToggle">
                    <div class="admin-avatar"><x-icon name="user" /></div>
                    <span>{{ auth()->user()->name ?? 'Admin' }}</span>
                    <span><x-icon name="chevron-down" /></span>

                    <div class="admin-menu" id="adminMenu">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>


        {{-- Inventory summary cards --}}
        <div class="grid">

            <div class="stat-card">
                <div class="stat-label">Total Products</div>
                <div class="stat-value">
                    {{ number_format($totalProducts) }}
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Total Stock Units</div>
                <div class="stat-value">
                    {{ number_format($totalStock) }}
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Low-Stock Products</div>
                <div class="stat-value">
                    {{ number_format($lowStockCount) }}
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Out-of-Stock Products</div>
                <div class="stat-value">
                    {{ number_format($outOfStockCount) }}
                </div>
            </div>

        </div>

        {{-- Inventory and movement filters --}}
<section class="panel">
    <h2 class="section-title">Filter Reports</h2>

    <form method="GET"
          action="{{ route('reports.index') }}"
          class="report-filters">

        <div class="filter-field">
            <label for="status">Inventory Status</label>

            <select name="status" id="status">
                <option value="all"
                    {{ ($filters['status'] ?? 'all') === 'all' ? 'selected' : '' }}>
                    All Products
                </option>

                <option value="in_stock"
                    {{ ($filters['status'] ?? '') === 'in_stock' ? 'selected' : '' }}>
                    In Stock
                </option>

                <option value="low_stock"
                    {{ ($filters['status'] ?? '') === 'low_stock' ? 'selected' : '' }}>
                    Low Stock
                </option>

                <option value="out_of_stock"
                    {{ ($filters['status'] ?? '') === 'out_of_stock' ? 'selected' : '' }}>
                    Out of Stock
                </option>
            </select>
        </div>

        <div class="filter-field">
            <label for="movement_type">Movement Type</label>

            <select name="movement_type" id="movement_type">
                <option value="all"
                    {{ ($filters['movement_type'] ?? 'all') === 'all' ? 'selected' : '' }}>
                    All Movements
                </option>

                <option value="in"
                    {{ ($filters['movement_type'] ?? '') === 'in' ? 'selected' : '' }}>
                    Stock In
                </option>

                <option value="out"
                    {{ ($filters['movement_type'] ?? '') === 'out' ? 'selected' : '' }}>
                    Stock Out
                </option>
            </select>
        </div>

        <div class="filter-field">
            <label for="date_from">Date From</label>

            <input
                type="date"
                name="date_from"
                id="date_from"
                value="{{ $filters['date_from'] ?? '' }}"
            >
        </div>

        <div class="filter-field">
            <label for="date_to">Date To</label>

            <input
                type="date"
                name="date_to"
                id="date_to"
                value="{{ $filters['date_to'] ?? '' }}"
            >
        </div>

        <div class="filter-actions">
            <button type="submit" class="filter-button">
                Apply Filters
            </button>

            <a href="{{ route('reports.index') }}"
               class="filter-button filter-reset">
                Reset
            </a>
        </div>

    </form>

    @if($errors->any())
        <div style="color: #b91c1c; font-size: 14px;">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif
</section>

{{-- Inventory Alerts --}}
<section class="panel">
    <h2 class="section-title">Inventory Alerts</h2>

    <p style="color: #6b7280; margin-top: -5px; margin-bottom: 18px;">
        Products that need restocking attention.
    </p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Current Stock</th>
                    <th>Low-Stock Threshold</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($inventoryAlerts as $product)
                    <tr>
                        <td>{{ $product->name }}</td>

                        <td>
                            {{ $product->category->name ?? 'Uncategorized' }}
                        </td>

                        <td>{{ number_format($product->stock) }}</td>

                        <td>
                            {{ number_format($product->low_stock_threshold) }}
                        </td>

                        <td>
                            @if ($product->stock <= 0)
                                <span class="tag tag-out">
                                    Out of Stock
                                </span>
                            @else
                                <span class="tag tag-low">
                                    Low Stock
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty">
                            No inventory alerts. All products are sufficiently stocked.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>


        {{-- Current inventory report --}}
        <section class="panel">
            <h2 class="section-title">Current Inventory</h2>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Current Stock</th>
                            <th>Low-Stock Threshold</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($products as $product)
                            <tr>
                                <td>{{ $product->name }}</td>

                                <td>
                                    {{ $product->category->name ?? 'Uncategorized' }}
                                </td>

                                <td>
                                    ₱ {{ number_format((float) $product->price, 2) }}
                                </td>

                                <td>{{ number_format($product->stock) }}</td>

                                <td>
                                    {{ number_format($product->low_stock_threshold) }}
                                </td>

                                <td>
                                    @if($product->stock <= 0)
                                        <span class="tag tag-out">
                                            Out of Stock
                                        </span>
                                    @elseif($product->stock <= $product->low_stock_threshold)
                                        <span class="tag tag-low">
                                            Low Stock
                                        </span>
                                    @else
                                        <span class="tag tag-normal">
                                            In Stock
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">
                                    No products found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top: 18px;">
    {{ $movements->links() }}
</div>
        </section>


        {{-- Recent stock transactions --}}
        <section class="panel">
            <h2 class="section-title">Recent Stock Movements</h2>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Movement Type</th>
                            <th>Quantity</th>
                            <th>Remarks</th>
                            <th>Date and Time</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($movements as $movement)
                            <tr>
                                <td>
                                    {{ $movement->product->name ?? 'Unknown Product' }}
                                </td>

                                <td>
                                    @if($movement->type === 'in')
                                        <span class="tag tag-in">STOCK IN</span>
                                    @else
                                        <span class="tag tag-stock-out">STOCK OUT</span>
                                    @endif
                                </td>

                                <td>{{ number_format($movement->quantity) }}</td>

                                <td>{{ $movement->remarks ?: '—' }}</td>

                                <td>
                                    {{ $movement->created_at
                                        ? $movement->created_at->format('M d, Y h:i A')
                                        : '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty">
                                    No stock movements found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </main>


    <script>
        const adminToggle = document.getElementById('adminToggle');
        const adminMenu = document.getElementById('adminMenu');

        if (adminToggle && adminMenu) {
            adminToggle.addEventListener('click', function (event) {
                if (!event.target.closest('button')) {
                    adminToggle.classList.toggle('open');
                }
            });

            document.addEventListener('click', function (event) {
                if (!adminToggle.contains(event.target)) {
                    adminToggle.classList.remove('open');
                }
            });
        }
    </script>

</body>
</html>