<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - Camayo Magic Touch</title>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        .admin {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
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
            background: #e9f0ff;
        }

        .red-icon {
            background: #ffeded;
        }

        .green-icon {
            background: #eaf8ee;
        }

        .purple-icon {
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
</head>

<body>

    <!-- ================= SIDEBAR ================= -->

    <aside class="sidebar">

        <div class="logo">
            <div class="logo-icon">◇</div>

            <span>
                Camayo Magic<br>
                Touch
            </span>
        </div>

        <nav class="nav">

            <a href="{{ route('admin.dashboard') }}" class="active">
                <span class="nav-icon">⌂</span>
                <span class="nav-text">Dashboard</span>
            </a>

            <a href="/categories">
                <span class="nav-icon">▣</span>
                <span class="nav-text">Products</span>
            </a>

            <a href="#">
                <span class="nav-icon">▤</span>
                <span class="nav-text">Reports</span>
            </a>

            <a href="#">
                <span class="nav-icon">▥</span>
                <span class="nav-text">Sales</span>
            </a>

            <!-- ADMIN ONLY -->
            <a href="/admin/accounts">
                <span class="nav-icon">👥</span>
                <span class="nav-text">Accounts</span>
            </a>

            <a href="/admin/accounts/archived">
                <span class="nav-icon">🗄</span>
                <span class="nav-text">Archived Accounts</span>
            </a>

        </nav>

        <div class="logout">

            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit">
                        ⇥ &nbsp;
                        <span class="nav-text">Logout</span>
                    </button>
                </form>
            @else
                <a href="/login" style="color:white; text-decoration:none;">
                    ⇥ &nbsp; Login
                </a>
            @endauth

        </div>

    </aside>


    <!-- ================= MAIN CONTENT ================= -->

    <main class="content">

        <!-- TOP BAR -->

        <div class="topbar">

            <h1 class="page-title">
                Admin Dashboard
            </h1>

            <div class="top-right">

                <div class="search-box">
                    🔍
                    <input type="text" placeholder="Search...">
                </div>

                <div class="admin">

                    <div class="admin-avatar">
                        👤
                    </div>

                    <span>
                        {{ auth()->user()->name ?? 'Admin' }}
                    </span>

                    <span>⌄</span>

                </div>

            </div>

        </div>


        <!-- ================= STATISTICS ================= -->

        <section class="stats">

            <div class="stat-card">

                <div class="stat-title">
                    Total Products
                </div>

                <div class="stat-value">
                    152
                </div>

                <div class="stat-change positive">
                    ↑ 12% <span style="color:#596273;">from last month</span>
                </div>

                <div class="stat-icon blue-icon">
                    📦
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-title">
                    Low Stock Items
                </div>

                <div class="stat-value">
                    18
                </div>

                <div class="stat-change negative">
                    ↓ 5% <span style="color:#596273;">from last month</span>
                </div>

                <div class="stat-icon red-icon">
                    ⚠
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-title">
                    Total Sales (This Month)
                </div>

                <div class="stat-value">
                    ₱ 78,450.00
                </div>

                <div class="stat-change positive">
                    ↑ 18% <span style="color:#596273;">from last month</span>
                </div>

                <div class="stat-icon green-icon">
                    ↗
                </div>

            </div>


            <div class="stat-card">

                <div class="stat-title">
                    Total Orders (This Month)
                </div>

                <div class="stat-value">
                    64
                </div>

                <div class="stat-change positive">
                    ↑ 8% <span style="color:#596273;">from last month</span>
                </div>

                <div class="stat-icon purple-icon">
                    🛒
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

                    <select class="period-select">
                        <option>This Month</option>
                        <option>Last Month</option>
                        <option>This Year</option>
                    </select>

                </div>

                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>

            </div>


            <!-- TOP SELLING PRODUCTS -->

            <div class="chart-card">

                <div class="chart-header">

                    <h2 class="chart-title">
                        Top Selling Products
                    </h2>

                    <select class="period-select">
                        <option>This Month</option>
                        <option>Last Month</option>
                        <option>This Year</option>
                    </select>

                </div>

                <div class="chart-container">
                    <canvas id="productsChart"></canvas>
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
                            <span class="legend-number">98 (64%)</span>
                        </div>

                        <div class="legend-item">
                            <span class="legend-dot legend-orange"></span>
                            <span>Low Stock</span>
                            <span class="legend-number">18 (12%)</span>
                        </div>

                        <div class="legend-item">
                            <span class="legend-dot legend-red"></span>
                            <span>Out of Stock</span>
                            <span class="legend-number">36 (24%)</span>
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

                    <button class="view-all">
                        View All
                    </button>

                </div>

                <table class="sales-table">

                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <tr>
                            <td><strong>#INV-1001</strong></td>
                            <td>Juan Dela Cruz</td>
                            <td>May 25, 2026</td>
                            <td>₱ 2,450.00</td>
                            <td>
                                <span class="status completed">
                                    Completed
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td><strong>#INV-1002</strong></td>
                            <td>Maria Santos</td>
                            <td>May 25, 2026</td>
                            <td>₱ 1,150.00</td>
                            <td>
                                <span class="status completed">
                                    Completed
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td><strong>#INV-1003</strong></td>
                            <td>Pedro Reyes</td>
                            <td>May 24, 2026</td>
                            <td>₱ 3,980.00</td>
                            <td>
                                <span class="status completed">
                                    Completed
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td><strong>#INV-1004</strong></td>
                            <td>Ana Garcia</td>
                            <td>May 24, 2026</td>
                            <td>₱ 950.00</td>
                            <td>
                                <span class="status pending">
                                    Pending
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <td><strong>#INV-1005</strong></td>
                            <td>Luis Mendoza</td>
                            <td>May 23, 2026</td>
                            <td>₱ 1,780.00</td>
                            <td>
                                <span class="status completed">
                                    Completed
                                </span>
                            </td>
                        </tr>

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

        const salesCtx = document.getElementById('salesChart');

        new Chart(salesCtx, {

            type: 'line',

            data: {

                labels: [
                    'May 1',
                    'May 6',
                    'May 11',
                    'May 16',
                    'May 21',
                    'May 26',
                    'May 31'
                ],

                datasets: [{
                    label: 'Sales',

                    data: [
                        4000,
                        5500,
                        8800,
                        11200,
                        15000,
                        7000,
                        10500
                    ],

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

                labels: [
                    'Ink Cartridge Black',
                    'Bond Paper A4',
                    'USB Flash Drive 32GB',
                    'Keyboard Wired',
                    'Mouse Wireless'
                ],

                datasets: [{

                    data: [
                        120,
                        98,
                        76,
                        64,
                        52
                    ],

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

                labels: [
                    'In Stock',
                    'Low Stock',
                    'Out of Stock'
                ],

                datasets: [{

                    data: [
                        98,
                        18,
                        36
                    ],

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

    </script>

</body>
</html>