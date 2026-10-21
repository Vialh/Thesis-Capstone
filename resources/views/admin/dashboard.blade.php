<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - Camayo Magic Touch</title>


    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>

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

        /* ================= SIDEBAR ================= */

        .sidebar {
            width: 235px;
            height: 100vh;
            background: linear-gradient(180deg, #123d8f, #174fb5);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            z-index: 100;
        }

        .logo {
            
            height: 95px;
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
            gap: 14px;
            color: white;
            text-decoration: none;
            padding: 14px 16px;
            margin-bottom: 7px;
            border-radius: 7px;
            font-size: 15px;
            font-weight: bold;
            transition: 0.2s;
        }

        .nav a:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .nav a.active {
            background: #2167ed;
        }

        .nav-icon {
            width: 24px;
            text-align: center;
            font-size: 20px;
        }

        .logout {
            margin-top: auto;
            padding: 15px 10px 25px;
            border-top: 1px solid rgba(255,255,255,0.15);
        }

        .logout form {
            margin: 0;
        }

        .logout button {
            width: 100%;
            border: none;
            background: transparent;
            color: white;
            text-align: left;
            padding: 13px 16px;
            border-radius: 7px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        .logout button:hover {
            background: rgba(255,255,255,0.12);
        }

        /* ================= MAIN CONTENT ================= */

        .content {
            margin-left: 235px;
            min-height: 100vh;
            padding: 28px 32px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
        }

        .page-title {
            font-size: 34px;
            font-weight: 700;
            margin: 0;
        }

        .top-right {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .search-box {
            width: 225px;
            height: 42px;
            border: 1px solid #e0e5ed;
            background: white;
            border-radius: 9px;
            display: flex;
            align-items: center;
            padding: 0 14px;
            color: #7d8797;
        }

        .search-box input {
            border: none;
            outline: none;
            width: 100%;
            margin-left: 8px;
            font-size: 14px;
        }

        .notification-wrap {
            position: relative;
        }

        .notification-toggle {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            position: relative;
            border: 1px solid #e0e5ed;
            border-radius: 9px;
            background: white;
            color: #344054;
            cursor: pointer;
        }

        .notification-toggle:hover,
        .notification-toggle[aria-expanded="true"] {
            background: #f3f6fb;
        }

        .notification-count {
            position: absolute;
            top: -6px;
            right: -6px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #f7f9fc;
            border-radius: 10px;
            background: #d92d20;
            color: white;
            font-size: 10px;
            font-weight: 700;
        }

        .notification-panel {
            display: none;
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            width: min(360px, calc(100vw - 32px));
            max-height: 420px;
            overflow-y: auto;
            background: white;
            border: 1px solid #e0e5ed;
            border-radius: 9px;
            box-shadow: 0 12px 28px rgba(23, 32, 51, 0.16);
            z-index: 120;
        }

        .notification-wrap.open .notification-panel {
            display: block;
        }

        .notification-heading {
            padding: 14px 16px;
            border-bottom: 1px solid #edf0f4;
            font-size: 14px;
            font-weight: 700;
        }

        .notification-item {
            display: block;
            text-decoration: none;
            padding: 13px 16px;
            border-bottom: 1px solid #edf0f4;
        }

        .notification-item:hover, .notification-item:focus-visible {
            background: #eef3fb;
            outline: 2px solid #2563eb;
            outline-offset: -2px;
        }

        .notification-item:last-child {
            border-bottom: 0;
        }

        .notification-message {
            color: #344054;
            font-size: 13px;
            line-height: 1.45;
        }

        .notification-meta {
            margin-top: 6px;
            color: #7d8797;
            font-size: 11px;
        }

        .notification-empty {
            padding: 20px 16px;
            color: #7d8797;
            font-size: 13px;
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
            min-width: 190px;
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

        .admin-menu a,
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
            text-decoration: none;
            cursor: pointer;
        }

        .admin-menu a:hover,
        .admin-menu button:hover {
            background: #f1f4f9;
        }

        .admin-menu form {
            margin: 0;
        }

        /* ================= STAT CARDS ================= */

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            border: 1px solid #e4e8ef;
            border-radius: 12px;
            padding: 24px;
            min-height: 160px;
            position: relative;
        }

        .stat-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .stat-value {
            font-size: 29px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .stat-change {
            font-size: 13px;
        }

        .positive {
            color: #1da34a;
        }

        .negative {
            color: #ef3e3e;
        }

        .stat-icon {
            position: absolute;
            right: 22px;
            top: 30px;
            width: 52px;
            height: 52px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
        }

        .blue-icon {
            color: #2563eb;
            background: #e9f0ff;
        }

        .red-icon {
            color: #dc2626;
            background: #ffeded;
        }

        .green-icon {
            color: #16a34a;
            background: #eaf8ee;
        }

        .purple-icon {
            color: #7c3aed;
            background: #f0eaff;
        }

        /* ================= CHART ROW ================= */

        .chart-row {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .chart-card {
            background: white;
            border: 1px solid #e4e8ef;
            border-radius: 12px;
            padding: 24px;
            min-height: 365px;
        }

        .chart-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .chart-title {
            font-size: 18px;
            font-weight: bold;
            margin: 0;
        }

        .period-select {
            border: 1px solid #dce2ea;
            background: white;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 13px;
        }

        .chart-container {
            height: 275px;
            position: relative;
        }

        /* ================= BOTTOM ROW ================= */

        .bottom-row {
            display: grid;
            grid-template-columns: 1fr 1.7fr;
            gap: 20px;
        }

        .stock-card,
        .sales-card {
            background: white;
            border: 1px solid #e4e8ef;
            border-radius: 12px;
            padding: 24px;
        }

        .stock-content {
            height: 250px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 25px;
        }

        .stock-chart {
            width: 230px;
            height: 230px;
        }

        .stock-legend {
            display: flex;
            flex-direction: column;
            gap: 17px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 14px;
        }

        .legend-dot {
            width: 11px;
            height: 11px;
            border-radius: 50%;
        }

        .legend-green {
            background: #3bb65d;
        }

        .legend-orange {
            background: #f39a20;
        }

        .legend-red {
            background: #ef4141;
        }

        .legend-number {
            margin-left: 8px;
            font-weight: bold;
        }

        /* ================= TABLE ================= */

        .sales-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .view-all {
            border: 1px solid #dce2ea;
            background: white;
            color: #1261e8;
            padding: 8px 13px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
        }

        .sales-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .sales-table th {
            background: #f8fafc;
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #e4e8ef;
        }

        .sales-table td {
            padding: 12px;
            border-bottom: 1px solid #edf0f4;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .completed {
            color: #15803d;
            background: #dcfce7;
        }

        .pending {
            color: #c87900;
            background: #fff0cf;
        }

        /* ================= RESPONSIVE ================= */

        @media (max-width: 1200px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .chart-row,
            .bottom-row {
                grid-template-columns: 1fr;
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
                padding: 15px 5px;
            }

            .logout button {
                text-align: center;
            }

            .content {
                margin-left: 70px;
                padding: 20px;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .top-right {
                width: 100%;
                justify-content: space-between;
            }

            .search-box {
                width: 60%;
            }

            .stock-content {
                flex-direction: column;
                height: auto;
                padding: 15px;
            }

            .sales-card {
                overflow-x: auto;
            }

            .sales-table {
                min-width: 650px;
            }
        }
    </style>
    @include('partials.navigation')
</head>

<body>

    <!-- ================= SIDEBAR ================= -->

    <aside class="sidebar">

        <div class="logo">
            <div class="logo-icon"><x-icon name="crown" /></div>

            <span>
                Camayo Magic<br>
                Touch
            </span>
        </div>

        <nav class="nav">

            <a href="{{ route('admin.dashboard') }}" class="active">
                <span class="nav-icon"><x-icon name="home" /></span>
                <span class="nav-text">Home</span>
            </a>

            <a href="{{ route('products.index') }}">
                <span class="nav-icon"><x-icon name="package" /></span>
                <span class="nav-text">Products</span>
            </a>

            <a href="{{ route('raw-materials.index') }}">
                <span class="nav-icon"><x-icon name="layers" /></span>
                <span class="nav-text">Raw Materials</span>
            </a>

            <a href="{{ route('sales.index') }}">
                <span class="nav-icon"><x-icon name="wallet" /></span>
                <span class="nav-text">Sales</span>
            </a>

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


    <!-- ================= MAIN CONTENT ================= -->

    <main class="content">
        @if(session('notification_notice'))<p role="status" style="padding: 16px; background: #eef3fb; border-radius: 8px;">{{ session('notification_notice') }}</p>@endif

        <!-- TOP BAR -->

        <div class="topbar">

            <h1 class="page-title">
                Dashboard
            </h1>

            <div class="top-right">

                <div class="search-box">
                    <x-icon name="search" />
                    <input type="text" placeholder="Search...">
                </div>

                @if(auth()->user()->role === 'admin')
                    <div class="notification-wrap" id="notificationMenu">
                        <button class="notification-toggle" id="notificationToggle" type="button" aria-label="Recent item notifications" aria-expanded="false" aria-controls="notificationPanel" data-read-url="{{ route('admin.product-activities.read') }}" data-csrf-token="{{ csrf_token() }}">
                            <x-icon name="bell" style="font-size: 20px;" />
                            @if($unreadProductActivityCount > 0)
                                <span class="notification-count">{{ $unreadProductActivityCount }}</span>
                            @endif
                        </button>
                        <div class="notification-panel" id="notificationPanel" role="region" aria-label="Recent item activity">
                            <div class="notification-heading">Recent item activity</div>
                            @forelse($productActivities as $activity)
                                <a class="notification-item" href="{{ route('admin.product-activities.open', $activity) }}">
                                    <div class="notification-message">{{ $activity->message }}</div>
                                    <div class="notification-meta">{{ $activity->actor_name }} · {{ $activity->created_at->diffForHumans() }}</div>
                                </a>
                            @empty
                                <div class="notification-empty">No item activity yet.</div>
                            @endforelse
                        </div>
                    </div>
                @endif

                <div class="admin" id="adminMenuToggle" tabindex="0" role="button" aria-expanded="false" aria-controls="adminMenu">

                    <div class="admin-avatar">
                        <x-icon name="user" />
                    </div>

                    <span>
                        {{ auth()->user()->name ?? 'Admin' }}
                    </span>

                    <span><x-icon name="chevron-down" /></span>

                    <div class="admin-menu" id="adminMenu">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">Logout</button>
                        </form>
                    </div>

                </div>

            </div>

        </div>


        <!-- ================= STATISTICS ================= -->

        <section class="stats">

            <div class="stat-card">

                <div class="stat-title">
                    Total Product
                </div>

                <div class="stat-value">
                    {{ $productCount ?? '' }}
                </div>

                <div class="stat-change positive">
                    {{ $productCount > 0 ? 'Available' : '' }}
                </div>

                <div class="stat-icon blue-icon">
                    <x-icon name="package" />
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-title">
                    <a href="{{ route('raw-materials.index', ['status' => 'low_stock']) }}" style="color: inherit; text-decoration: none;">Low Stock Materials</a>
                </div>

                <div class="stat-value">
                    {{ $lowStockCount ?? '' }}
                </div>

                <div class="stat-change negative">
                    {{ $lowStockCount > 0 ? 'Needs restock' : '' }}
                </div>

                <div class="stat-icon red-icon">
                    <x-icon name="alert" />
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-title">
                    Total Sale (This Month)
                </div>

                <div class="stat-value">
                    {{ $totalSalesThisMonth > 0 ? '₱ ' . number_format($totalSalesThisMonth, 2) : '' }}
                </div>

                <div class="stat-change positive">
                    {{ $totalSalesThisMonth > 0 ? 'Updated' : '' }}
                </div>

                <div class="stat-icon green-icon">
                    <x-icon name="trending-up" />
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-title">
                    Total Orders (This Month)
                </div>

                <div class="stat-value">
                    {{ $totalOrdersThisMonth ?? '' }}
                </div>

                <div class="stat-change positive">
                    {{ $totalOrdersThisMonth > 0 ? 'Updated' : '' }}
                </div>

                <div class="stat-icon purple-icon">
                    <x-icon name="cart" />
                </div>

            </div>

        </section>


        <!-- ================= SALES + TOP PRODUCTS ================= -->

        <section class="chart-row">

            <!-- SALES OVERVIEW -->

            <div class="chart-card">

                <div class="chart-header">

                    <h2 class="chart-title">
                        Sales Overview
                    </h2>

                    <form method="GET">
                        <select class="period-select" name="period" aria-label="Sales reporting period" onchange="this.form.requestSubmit()">
                            <option value="this_month" @selected($period === 'this_month')>This Month</option>
                            <option value="last_month" @selected($period === 'last_month')>Last Month</option>
                            <option value="this_year" @selected($period === 'this_year')>This Year</option>
                        </select>
                        <noscript><button type="submit">Apply</button></noscript>
                    </form>

                </div>

                <div class="chart-container" style="position: relative;">
                    <canvas id="salesChart" role="img" aria-label="Sales revenue by day"></canvas>
                    @unless($hasSales)<p style="position: absolute; inset: 40% 0 auto; text-align: center; background: white;">No completed sales in this period.</p>@endunless
                </div>

            </div>


            <!-- TOP SELLING PRODUCTS -->

            <div class="chart-card">

                <div class="chart-header">

                    <h2 class="chart-title">
                        Top Selling Products
                    </h2>

                    <form method="GET">
                        <select class="period-select" name="period" aria-label="Sales reporting period" onchange="this.form.requestSubmit()">
                            <option value="this_month" @selected($period === 'this_month')>This Month</option>
                            <option value="last_month" @selected($period === 'last_month')>Last Month</option>
                            <option value="this_year" @selected($period === 'this_year')>This Year</option>
                        </select>
                        <noscript><button type="submit">Apply</button></noscript>
                    </form>

                </div>

                <div class="chart-container" style="position: relative;">
                    <canvas id="productsChart" role="img" aria-label="Top products by units sold"></canvas>
                    @if(empty($topProductLabels))<p style="position: absolute; inset: 40% 0 auto; text-align: center; background: white;">No products sold in this period.</p>@endif
                </div>

            </div>

        </section>


        <!-- ================= STOCK + RECENT SALES ================= -->

        <section class="bottom-row">

            <!-- STOCK STATUS -->

            <div class="stock-card">

                <div class="chart-header">

                    <h2 class="chart-title">
                        Stock Status
                    </h2>

                </div>

                <div class="stock-content">

                    <div class="stock-chart">
                        <canvas id="stockChart"></canvas>
                    </div>

                    <div class="stock-legend">

                        <div class="legend-item">
                            <span class="legend-dot legend-green"></span>
                            <span>In Stock</span>
                            <span class="legend-number"></span>
                        </div>

                        <div class="legend-item">
                            <span class="legend-dot legend-orange"></span>
                            <span>Low Stock</span>
                            <span class="legend-number"></span>
                        </div>

                        <div class="legend-item">
                            <span class="legend-dot legend-red"></span>
                            <span>Out of Stock</span>
                            <span class="legend-number"></span>
                        </div>

                    </div>

                </div>

            </div>


            <!-- RECENT SALES -->

            <div class="sales-card">

                <div class="sales-header">

                    <h2 class="chart-title">
                        Recent Sales
                    </h2>

                    <a class="view-all" href="{{ route('sales.index') }}">Open Sales</a>

                </div>

                <table class="sales-table">

                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($recentSales as $sale)
                            <tr>
                                <td>{{ $sale->product->name ?? 'Deleted product' }}</td>
                                <td>{{ number_format($sale->quantity) }}</td>
                                <td>{{ $sale->sold_at->format('M d, Y H:i') }}</td>
                                <td>&#8369; {{ number_format((float) $sale->total_price, 2) }}</td>
                                <td>Paid</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No completed sales yet.</td></tr>
                        @endforelse
                    </tbody>

                </table>

            </div>

        </section>

    </main>


    <!-- ================= CHARTS ================= -->

    <script>

        /*
        ============================================
        SALES OVERVIEW LINE CHART
        ============================================
        */

        window.addEventListener('DOMContentLoaded', () => {
        if (typeof Chart === 'undefined') return;
        const salesCtx = document.getElementById('salesChart');

        new Chart(salesCtx, {

            type: 'line',

            data: {

                labels: @js($salesChartLabels),

                datasets: [{
                    label: 'Sales',

                    data: @js($salesChartData),

                    borderWidth: 3,

                    pointRadius: 4,

                    pointHoverRadius: 6,

                    tension: 0.35,

                    fill: true,

                    backgroundColor: 'rgba(37, 99, 235, 0.08)',

                    borderColor: '#2563eb',

                    pointBackgroundColor: '#2563eb'
                }]
            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    }
                },

                scales: {

                    y: {
                        beginAtZero: true,

                        ticks: {
                            callback: function(value) {
                                return value >= 1000
                                    ? (value / 1000) + 'K'
                                    : value;
                            }
                        },

                        grid: {
                            color: '#edf0f4'
                        }
                    },

                    x: {
                        grid: {
                            display: false
                        }
                    }

                }
            }

        });


        /*
        ============================================
        TOP SELLING PRODUCTS BAR CHART
        ============================================
        */

        const productsCtx = document.getElementById('productsChart');

        new Chart(productsCtx, {

            type: 'bar',

            data: {

                labels: @js($topProductLabels),

                datasets: [{

                    label: 'Units sold',
                    data: @js($topProductData),

                    backgroundColor: '#2563eb',

                    borderRadius: 4,

                    barThickness: 22

                }]
            },

            options: {

                indexAxis: 'y',

                responsive: true,

                maintainAspectRatio: false,

                plugins: {

                    legend: {
                        display: false
                    }

                },

                scales: {

                    x: {

                        beginAtZero: true,

                        grid: {
                            color: '#edf0f4'
                        }

                    },

                    y: {

                        grid: {
                            display: false
                        }

                    }

                }

            }

        });


        /*
        ============================================
        STOCK STATUS DOUGHNUT CHART
        ============================================
        */

        const stockCtx = document.getElementById('stockChart');

        new Chart(stockCtx, {

            type: 'doughnut',

            data: {

                labels: [],

                datasets: [{

                    data: [],

                    backgroundColor: [
                        '#3bb65d',
                        '#f39a20',
                        '#ef4141'
                    ],

                    borderWidth: 2,

                    borderColor: '#ffffff'
                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: '62%',

                plugins: {

                    legend: {
                        display: false
                    }

                }

            }

        });
        });

        const adminMenuToggle = document.getElementById('adminMenuToggle');
        const notificationMenu = document.getElementById('notificationMenu');
        const notificationToggle = document.getElementById('notificationToggle');

        if (notificationMenu && notificationToggle) {
            notificationToggle.addEventListener('click', () => {
                const isOpen = notificationMenu.classList.toggle('open');
                notificationToggle.setAttribute('aria-expanded', String(isOpen));

                const notificationCount = notificationToggle.querySelector('.notification-count');
                if (isOpen && notificationCount) {
                    fetch(notificationToggle.dataset.readUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': notificationToggle.dataset.csrfToken,
                            'Accept': 'application/json',
                        },
                    }).then((response) => {
                        if (response.ok) {
                            notificationCount.remove();
                        }
                    });
                }
            });

            notificationMenu.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    notificationMenu.classList.remove('open');
                    notificationToggle.setAttribute('aria-expanded', 'false');
                    notificationToggle.focus();
                }
            });
        }

        const setAdminMenuState = (isOpen) => {
            adminMenuToggle.classList.toggle('open', isOpen);
            adminMenuToggle.setAttribute('aria-expanded', String(isOpen));
        };

        adminMenuToggle.addEventListener('click', (event) => {
            if (event.target.closest('a, button')) {
                return;
            }

            setAdminMenuState(!adminMenuToggle.classList.contains('open'));
        });

        adminMenuToggle.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                setAdminMenuState(!adminMenuToggle.classList.contains('open'));
            }

            if (event.key === 'Escape') {
                setAdminMenuState(false);
            }
        });

        document.addEventListener('click', (event) => {
            if (!adminMenuToggle.contains(event.target)) {
                setAdminMenuState(false);
            }

            if (notificationMenu && !notificationMenu.contains(event.target)) {
                notificationMenu.classList.remove('open');
                notificationToggle.setAttribute('aria-expanded', 'false');
            }
        });

    </script>

</body>
</html>
